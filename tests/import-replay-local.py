"""Run Day 25 on a disposable Windows MariaDB instance using retained import packages."""
import hashlib
import json
import os
from pathlib import Path
import secrets
import shutil
import socket
import subprocess
import tempfile
import time

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / "storage/import"
BIN = next((SOURCE / "mariadb-runtime").glob("*/bin/mariadb-install-db.exe")).parent


def run_test(work):
    data = work / "db"
    mirror = work / "project"
    packages = mirror / "storage/import"
    packages.mkdir(parents=True)
    for folder in ("app", "bootstrap", "scripts/import", "database/schema", "public/wp-content/uploads"):
        shutil.copytree(ROOT / folder, mirror / folder)
    for filename in ("products.json", "categories.json", "images.json"):
        shutil.copyfile(SOURCE / filename, packages / filename)

    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = str(sock.getsockname()[1])
    password = secrets.token_hex(24)
    env = dict(os.environ, MYSQL_PWD=password, APP_ENV="local", DENORS_DB_HOST="127.0.0.1",
               DENORS_DB_PORT=port, DENORS_DB_NAME="denors_local", DENORS_DB_USER="root",
               DENORS_DB_PASSWORD=password)
    subprocess.run([BIN / "mariadb-install-db.exe", "--datadir="+str(data), "--password="+password],
                   check=True, stdout=subprocess.DEVNULL)
    server = subprocess.Popen([BIN / "mariadbd.exe", "--no-defaults", "--datadir="+str(data),
                               "--bind-address=127.0.0.1", "--port="+port], cwd=BIN)
    connect = ["--no-defaults", "--protocol=tcp", "--host=127.0.0.1", "--port="+port, "--user=root"]
    client = [BIN / "mariadb.exe", *connect, "--batch", "--skip-column-names"]
    def sql(statement, database=True):
        return subprocess.check_output(client + (["denors_local"] if database else []),
                                       input=statement.encode(), env=env)
    def load(name, *options, expect_failure=False):
        result = subprocess.run(["php", mirror / "scripts/import" / name, *options], env=env,
                                capture_output=True, text=True)
        if expect_failure:
            if not result.returncode or "Product price does not match source" not in result.stderr:
                raise RuntimeError("Expected rollback for invalid source price")
        elif result.returncode:
            raise RuntimeError(result.stderr)
    def digest():
        dump = subprocess.check_output([BIN / "mariadb-dump.exe", *connect, "--no-create-info",
                                       "--skip-comments", "--order-by-primary", "denors_local"], env=env)
        return hashlib.sha256(dump).digest()
    try:
        for attempt in range(100):
            if server.poll() is not None:
                raise RuntimeError("Isolated MariaDB exited")
            if subprocess.run(client+["-e", "SELECT 1"], env=env, capture_output=True).returncode == 0:
                break
            time.sleep(.2)
        actual = Path(sql("SELECT @@datadir", False).decode().strip()).resolve()
        if actual != data.resolve():
            raise RuntimeError("Unexpected database instance")
        sql("CREATE DATABASE denors_local CHARACTER SET utf8mb4", False)
        for schema in ("catalog", "category-content", "orders", "estimates", "admin-catalog"):
            sql((mirror / f"database/schema/{schema}.sql").read_text(encoding="utf-8"))
        load("load.php", "--apply")
        load("load-categories.php", "--apply")
        package = json.loads((packages / "products.json").read_bytes())
        product_id = package["products"][0]["source_id"]
        snapshot = json.dumps([dict(source_id=product_id, quantity=2, unit_price_kopecks=123)])
        for table, field in (("orders","items_json"), ("estimates","snapshot_json")):
            sql(f"INSERT INTO denors_{table} (public_token,submission_key,customer_name,phone,comment,"
                f"{field},known_total_kopecks,price_pending,status,created_at) VALUES "
                f"(REPEAT('a',64),REPEAT('b',64),'fixture','','','{snapshot}',246,0,'test_new',NOW())")
        sql(f"""INSERT INTO denors_catalog_changes VALUES ('product','{product_id}',
            '{{"name":"fixture override"}}',1,1,NOW())""")
        baseline = digest()
        for options in ([], ["--apply"]):
            for loader in ("load.php", "load-categories.php"):
                load(loader, *options)
                if digest() != baseline:
                    raise RuntimeError("Repeated load changed catalog or protected rows: "+loader)
        backups = packages / "backups"
        for prefix, table, count in (("catalog", "denors_products", 452), ("categories", "denors_category_content", 54)):
            copies = [json.loads(p.read_bytes()) for p in backups.glob(prefix+"-*.json")]
            if len(copies) != 2 or not any(len(copy[table]) == count for copy in copies):
                raise RuntimeError("Missing complete backup: "+prefix)
        package["products"][0]["name"] = "rollback fixture"
        # Trigger the loader's explicit price mismatch after earlier rows were updated.
        package["products"][-1]["price_source"] = "12.34"
        package["products"][-1]["price_kopecks"] = 1
        invalid = packages / "invalid.json"
        invalid.write_text(json.dumps(package), encoding="utf-8")
        load("load.php", "--apply", "--package="+str(invalid), expect_failure=True)
        if digest() != baseline:
            raise RuntimeError("Rollback did not restore the populated database")
        print("PASS: dry runs, reapply, populated backups, rollback, order/estimate snapshots and manual override.")
    finally:
        if server.poll() is None:
            subprocess.run([BIN / "mariadb-admin.exe", *connect, "shutdown"], env=env, capture_output=True)
            server.wait(timeout=30)


if __name__ == "__main__":
    with tempfile.TemporaryDirectory(prefix="denors-day25-") as directory:
        run_test(Path(directory))

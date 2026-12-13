<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV','staging'),['local','staging'],true))throw new RuntimeException('Local/staging only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$checks=0;
foreach(['denors_inquiries','denors_request_workflow','denors_request_events','denors_contact_settings','denors_contact_revisions'] as $table){$pdo->query('SELECT * FROM '.$table.' LIMIT 0');++$checks;}
$desk=new \Denors\Admin\RequestDesk($pdo);$desk->summary();++$checks;
foreach(\Denors\Admin\RequestDesk::KINDS as $kind=>$label){$rows=$desk->listing($kind,'',1);if(count($rows['rows'])>25)throw new RuntimeException('Page limit.');++$checks;}
$settings=new \Denors\Admin\ContactSettings($pdo,\Denors\Support\ContactChannels::fromEnvironment($env));$state=$settings->current();$settings->channels();
if($state['version']>0){$input=$state['values'];$input['mobile_panel']=$input['mobile_panel']?'1':'0';if(\Denors\Admin\ContactSettings::fields($input)!==$state['values'])throw new RuntimeException('Invalid saved settings.');}++$checks;
foreach($pdo->query('SELECT request_kind,status FROM denors_request_workflow')->fetchAll(PDO::FETCH_ASSOC) as $row){if(!isset(\Denors\Admin\RequestDesk::KINDS[$row['request_kind']],\Denors\Admin\RequestDesk::STATUSES[$row['status']]))throw new RuntimeException('Unknown workflow state.');++$checks;}
echo "PASS: $checks read-only request schema/list/settings checks. No records changed.\n";

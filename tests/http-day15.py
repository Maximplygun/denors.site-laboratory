"""Local-only HTTP/session regression. No saved orders, emails or browser automation."""
import http.cookiejar
import re
import sys
import urllib.error
import urllib.parse
import urllib.request

base = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8117'
if not re.fullmatch(r'http://127\.0\.0\.1:[0-9]+', base):
    raise SystemExit('Local PHP server only.')

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None

cookies = http.cookiejar.CookieJar()
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cookies), NoRedirect())
checks = 0

def request(path, data=None, method=None):
    body = None if data is None else urllib.parse.urlencode(data, doseq=True).encode()
    req = urllib.request.Request(base + path, data=body, method=method)
    try:
        response = client.open(req, timeout=15)
    except urllib.error.HTTPError as error:
        response = error
    return response.code, response.headers, response.read().decode('utf-8')

def check(ok, label):
    global checks
    if not ok:
        raise AssertionError(label)
    checks += 1

def hidden(body, key):
    return re.search(r'name="' + re.escape(key) + r'" value="([^"]*)"', body).group(1)

code, headers, body = request('/product/kontroller-stemax-fx210/')
check(code == 200 and '>Купить</button>' in body and '>Рассчитать смету</button>' in body, 'product actions')
check('noindex' in headers['X-Robots-Tag'] and headers['Cache-Control'] == 'no-store', 'private staging headers')
csrf, product = hidden(body, 'csrf'), hidden(body, 'product_id')
cookie = headers.get('Set-Cookie', '')
check('HttpOnly' in cookie and 'SameSite=Lax' in cookie, 'protected session cookie')
code, headers, _ = request('/cart/', {'csrf': csrf, 'action': 'add', 'product_id': product, 'quantity': '2'})
check(code == 303 and headers['Location'] == '/cart/', 'cart POST/redirect')
code, headers, _ = request('/estimate/', {'csrf': csrf, 'action': 'add', 'product_id': product, 'quantity': '3'})
check(code == 303 and headers['Location'] == '/estimate/', 'estimate POST/redirect')
request('/estimate/', {'csrf': csrf, 'action': 'update', 'product_id': product, 'quantity': '3'})
_, _, cart = request('/cart/')
check('name="quantity" value="2"' in cart, 'estimate did not change cart')
_, _, estimate = request('/estimate/')
check(re.search(r'name="quantity"[^>]*value="3"', estimate) and 'Стоимость рассчитывается индивидуально' in estimate, 'estimate quantity/individual service price')
post = {'action': 'submit', 'csrf': csrf, 'submission_key': hidden(estimate, 'submission_key'),
        'snapshot': hidden(estimate, 'snapshot'), 'name': 'Тест HTTP', 'phone': '1',
        'email': '', 'comment': '<script>test</script>', 'object_type': 'Тестовый объект',
        'services[]': ['installation'], 'consent': '1', 'website': ''}
code, _, error = request('/estimate/', post)
check(code == 422 and 'estimate-phone-error' in error and 'aria-invalid="true"' in error, 'HTTP field error associations')
check('&lt;script&gt;test&lt;/script&gt;' in error and '<script>test</script>' not in error, 'HTTP escaped preserved values')
code, _, _ = request('/estimate/', dict(post, csrf='bad'))
check(code == 403, 'estimate CSRF rejected')
_, _, checkout = request('/checkout/')
bad_order = dict(post, submission_key=hidden(checkout, 'submission_key'), snapshot=hidden(checkout, 'snapshot'))
code, _, error = request('/checkout/', bad_order)
check(code == 422 and 'customer-phone-error' in error and 'href="#customer-phone"' in error, 'cart checkout field error associations')
code, _, _ = request('/checkout/', dict(bad_order, csrf='bad'))
check(code == 403, 'cart CSRF rejected')
request('/cart/', {'csrf': csrf, 'action': 'remove', 'product_id': product})
_, _, estimate = request('/estimate/')
check(re.search(r'name="quantity"[^>]*value="3"', estimate), 'cart remove did not change estimate')
request('/estimate/', {'csrf': csrf, 'action': 'remove', 'product_id': product})
_, _, empty = request('/estimate/')
check('Оборудование пока не добавлено' in empty, 'estimate cleared')
check(request('/estimate-received/')[0] == 404, 'no fabricated receipt')
code, _, head = request('/estimate/', method='HEAD')
check(code == 200 and head == '', 'HEAD has no body')
for path, mime in [('/assets/css/mobile-bar.css', 'text/css'), ('/assets/js/modal-dialog.js', 'javascript'), ('/assets/js/mobile-bar.js', 'javascript')]:
    code, headers, _ = request(path)
    check(code == 200 and mime in headers['Content-Type'], 'asset MIME ' + path)
print(f'PASS: {checks} live local cart/estimate/session/form/asset checks; no orders created.')

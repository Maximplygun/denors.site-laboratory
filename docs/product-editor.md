# Редактор товаров и проверка SEO

В разделе «Товары» доступны создание и редактирование, в «Товары → Атрибуты» — справочник. Для доступа нужны существующие флаги админки и редактора каталога. Публикация отражается на витрине после сохранения. Снятие публикации выключает маршрут, выдачу, рекомендации и покупку. У опубликованного товара с пустой ценой остаются консультация и смета.

## Данные

Схема БД не меняется. Используются denors_products и журнал denors_catalog_changes / denors_catalog_revisions. Новые поля находятся в JSON editor. Справочник хранится как entity_kind attribute. Импортированные URL неизменны. Для новых товаров отведены ID от 1000000000. Slug фиксируется при первом сохранении. Перенос адреса собственного товара требует администратора и подтверждения постоянного перенаправления. Прежние адреса ведут сразу на последний. Для записи с отдельной SEO-историей изменение блокируется до согласования переноса.

Для одной характеристики создайте определение в справочнике или заполните новое название прямо в строке. Числа вводятся без единиц, логические значения — да или нет. Порядок справочника задаёт порядок выбора, порядок строк в товаре задаёт порядок таблицы. Фильтры появляются при наличии значений. Три группы вручную указанных ID выводятся общим блоком рекомендаций. Пустой выбор оставляет подбор из категории.

Редактор поддерживает H2–H4, абзацы, списки, таблицы и ссылки. При вставке из буфера сохраняется только текст. На сервере HTML собирается заново из разрешённых элементов. В редакторе изображений можно изменить порядок, ALT, отметить основное фото и убрать фото из карточки без удаления общего файла. Загрузка требует GD с WebP и записи в public/uploads. Размеры PHP post_max_size, upload_max_filesize и max_input_vars ограничивают размер формы.

## Метаданные

Приоритет имеют опубликованные изменения из «SEO», затем ручные поля товара, действительные Yoast, утверждённые шаблоны config/product-seo.php и генерация. Служебный Title, равный названию без отдельного Yoast, получает суффикс Денорс. Шаблоны категорий пока не утверждены. Canonical определяется адресом товара. Тестовые окружения всегда noindex. Production остаётся заблокирован в bootstrap. До запуска отдельно проверить HTTP-заголовки, robots.txt и sitemap.

Сохраняются обе старые схемы экспорта CSV. Опционально к заголовку расширенного файла в конце можно добавить три колонки в указанном порядке — Brand, Attributes JSON, Image ALT JSON. Атрибуты передаются объектом строковых значений, ALT списком строк по порядку фотографий. У такого файла строки должны быть целыми. Не использовать экспорт с неподтверждёнными техническими данными.

## Проверка

На локальной копии выполнить php tests/product-editor.php и php tests/admin-catalog-database.php. Изменяющие базу тесты запрещены на хостинге. В активном тестовом релизе можно выполнить php scripts/import/product-previews.php (создаёт только производные файлы в uploads) и php scripts/audit/products.php 25. Второй скрипт обращается к маршрутизатору приложения, без внешнего HTTP. Записывает storage/audit/seo/products.json. Внешняя проверка исходного снимка — php tests/products-http-staging.php из локальной папки с импортом до правок контента на хостинге.

[Список для редактора](audit/product-editor-review.md)

## Приёмка на локальной копии

Проверки 452 карточек и 201 цели ссылок в основном содержимом прошли без технических ошибок. Предупреждения вынесены в отдельный список. Проверено 733 исторических пути. Пройдены 62 проверки базы и административных прав, 28 проверок разметки, редактора и импорта и 18 браузерных проверок админки. Sticky проверен на длинном содержимом, при переходе к рекомендациям и с небольшой высотой окна.

Для карточки DAHUA на локальном сервере после генерации WebP Lighthouse показал 93 за производительность, 100 за доступность, 100 за Best Practices и 69 за SEO из-за noindex. LCP 3,0 с, CLS 0, TBT 0 мс. Это лабораторный замер одной страницы. Проверка на Timeweb и внешними валидаторами ожидается.

[Пример HTML и JSON-LD](audit/product-seo-example.md)

## Файлы доработки

- `app/Admin/CatalogEditor.php`
- `app/Admin/ProductEditing.php`
- `app/Application.php`
- `app/Catalog/CatalogChanges.php`
- `app/Catalog/ProductDetails.php`
- `app/Catalog/ProductHtml.php`
- `app/Catalog/ProductPreview.php`
- `app/Commerce/CartFlow.php`
- `app/Commerce/OrderRepository.php`
- `app/Commerce/ProductSelection.php`
- `app/Controllers/AdminCatalogController.php`
- `app/Controllers/CatalogController.php`
- `app/Import/ProductCsv.php`
- `app/Import/ProductRepository.php`
- `app/Seo/ProductSeo.php`
- `app/Seo/SeoRegistry.php`
- `bootstrap/app.php`
- `config/product-seo.php`
- `docs/audit/product-editor-review.md`
- `docs/audit/product-seo-example.md`
- `docs/product-editor.md`
- `docs/roadmap.md`
- `public/assets/css/product-editor.css`
- `public/assets/css/product.css`
- `public/assets/images/denors-icon.svg`
- `public/assets/js/product-editor.js`
- `public/assets/js/product.js`
- `resources/views/components/admin-attributes.php`
- `resources/views/components/admin-product.php`
- `resources/views/components/catalog-filters.php`
- `resources/views/components/catalog-product-card.php`
- `resources/views/pages/admin-catalog.php`
- `resources/views/pages/product.php`
- `resources/views/pages/search.php`
- `scripts/audit/products.php`
- `scripts/import/product-previews.php`
- `tests/admin-catalog-browser.mjs`
- `tests/admin-catalog-database.php`
- `tests/admin-catalog-fixture.php`
- `tests/admin-catalog-readonly.php`
- `tests/cart-database.php`
- `tests/import-database.php`
- `tests/product-editor.php`
- `tests/product-redesign-browser.mjs`
- `tests/product.php`
- `tests/products-http-staging.php`

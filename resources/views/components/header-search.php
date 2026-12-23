<div class="shell-search-slot">
<form class="shell-search" role="search" action="/shop/">
    <button class="shell-search-open" aria-label="Открыть поиск" aria-expanded="false" aria-controls="header-query" type="submit"><svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg></button>
    <div class="shell-query" id="header-query">
        <input type="search" name="q" value="<?= $escape(($data['query'] ?? null) instanceof \Denors\Catalog\SearchQuery ? $data['query']->text : '') ?>" maxlength="120" placeholder="Поиск оборудования" autocomplete="off" aria-label="Поиск оборудования">
        <button class="shell-search-close" type="button" aria-label="Закрыть поиск"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24"><path d="M6 6l12 12M6 18 18 6"/></svg></button>
        <div class="shell-results" hidden>
            <div role="status"></div>
            <div id="shell-options" role="listbox" aria-label="Товары"></div>
            <a class="shell-all" href="/shop/">Показать все результаты →</a>
        </div>
    </div>
</form>
</div>

<!-- Language Selector Styles -->
<style>
    .admin-lang-selector-bar {
        background: #1e293b;
        color: #ffffff;
        padding: 10px 18px;
        margin: 0 auto 15px auto;
        max-width: 880px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        box-sizing: border-box;
    }
    .admin-lang-selector-bar .bar-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #f8fafc;
    }
    .admin-lang-selector-bar .bar-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .admin-lang-selector {
        position: relative;
        display: inline-block;
        font-size: 13px;
        text-align: left;
    }
    .admin-lang-selector__trigger {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 14px;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        border-radius: 50px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        transition: all 0.2s ease;
    }
    .admin-lang-selector__trigger:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .admin-lang-selector__globe {
        display: inline-flex;
        align-items: center;
        color: #0284c7;
    }
    .admin-lang-selector__arrow {
        display: inline-flex;
        align-items: center;
        transition: transform 0.2s ease;
    }
    .admin-lang-selector.is-open .admin-lang-selector__arrow {
        transform: rotate(180deg);
    }
    .admin-lang-selector__dropdown {
        position: absolute;
        top: calc(100% + 6px);
        right: 0;
        width: 320px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        display: none;
        flex-direction: column;
        overflow: hidden;
        z-index: 1000000;
    }
    .admin-lang-selector.is-open .admin-lang-selector__dropdown {
        display: flex;
    }
    .admin-lang-selector__search-box {
        padding: 8px 10px;
        border-bottom: 1px solid #f1f5f9;
        background: #f8fafc;
    }
    .admin-lang-selector__search {
        width: 100%;
        padding: 6px 10px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 12px;
        outline: none;
        box-sizing: border-box;
    }
    .admin-lang-selector__search:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
    }
    .admin-lang-selector__list {
        list-style: none;
        margin: 0;
        padding: 4px 0;
        overflow-y: auto;
        max-height: 340px;
    }
    .admin-lang-selector__option {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 14px;
        cursor: pointer;
        transition: background 0.15s ease;
        border-bottom: 1px solid #f8fafc;
    }
    .admin-lang-selector__option:hover,
    .admin-lang-selector__option:focus {
        background: #f1f5f9;
        outline: none;
    }
    .admin-lang-selector__option.is-active {
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 600;
    }
    .admin-lang-selector__option-text {
        display: flex;
        flex-direction: column;
        gap: 2px;
        line-height: 1.25;
        text-align: left;
    }
    .admin-lang-selector__option-native {
        font-size: 13px;
        color: #0f172a;
        font-weight: 600;
    }
    .admin-lang-selector__option.is-active .admin-lang-selector__option-native {
        color: #1d4ed8;
    }
    .admin-lang-selector__option-secondary {
        font-size: 11px;
        color: #64748b;
    }
    .admin-lang-selector__option-country {
        font-size: 10px;
        color: #94a3b8;
    }
    .admin-lang-selector__check {
        width: 16px;
        height: 16px;
        color: #2563eb;
        display: none;
        flex-shrink: 0;
    }
    .admin-lang-selector__option.is-active .admin-lang-selector__check {
        display: inline-block;
    }
    .btn-invoice-tool {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        background: #0284c7;
        color: #ffffff;
        border: none;
        border-radius: 50px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        box-shadow: 0 2px 6px rgba(2, 132, 199, 0.3);
        transition: all 0.2s ease;
    }
    .btn-invoice-tool:hover {
        background: #0369a1;
        color: #ffffff;
    }
    .btn-invoice-tool-dark {
        background: #334155;
        box-shadow: 0 2px 6px rgba(51, 65, 85, 0.3);
    }
    .btn-invoice-tool-dark:hover {
        background: #1e293b;
    }

    /* Print Cleanliness */
    @media print {
        .admin-lang-selector-bar,
        .admin-lang-selector,
        .no-print,
        .floating-actions,
        .tm_hide_print,
        .goog-te-banner-frame,
        .skiptranslate,
        #google_translate_element {
            display: none !important;
        }
        body {
            top: 0px !important;
        }
    }
    .goog-te-banner-frame.skiptranslate,
    .goog-te-banner-frame {
        display: none !important;
    }
    body {
        top: 0px !important;
    }
    #goog-gt-tt, .goog-te-balloon-frame {
        display: none !important;
    }
    .goog-text-highlight {
        background: none !important;
        box-shadow: none !important;
    }
</style>

<!-- Top Language & Action Toolbar (Hidden during Print/PDF) -->
<div class="admin-lang-selector-bar no-print tm_hide_print notranslate" translate="no">
    <div class="bar-title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
            <polyline points="10 9 9 9 8 9"></polyline>
        </svg>
        <span>Invoice Document</span>
    </div>

    <div class="bar-actions">
        <!-- Language Selector -->
        <div class="admin-lang-selector" id="adminLangSelector">
            <button class="admin-lang-selector__trigger" type="button" id="adminLangTrigger" aria-haspopup="listbox" aria-expanded="false">
                <span class="admin-lang-selector__globe">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="2" y1="12" x2="22" y2="12"></line>
                        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                    </svg>
                </span>
                <span class="admin-lang-selector__current" id="adminLangCurrentLabel">English</span>
                <span class="admin-lang-selector__arrow">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </span>
            </button>

            <div class="admin-lang-selector__dropdown" id="adminLangDropdown">
                <div class="admin-lang-selector__search-box">
                    <input type="text" class="admin-lang-selector__search" id="adminLangSearch" placeholder="Search language..." autocomplete="off">
                </div>
                <ul class="admin-lang-selector__list" role="listbox" aria-label="Language options" id="adminLangList">
                    <li role="option" data-lang="en" aria-selected="true" class="admin-lang-selector__option is-active" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">English</span><span class="admin-lang-selector__option-secondary">(English)</span><span class="admin-lang-selector__option-country">United Kingdom, Ireland +1</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="sq" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Shqip</span><span class="admin-lang-selector__option-secondary">(Albanian)</span><span class="admin-lang-selector__option-country">Albania, Kosovo +1</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="ca" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Català</span><span class="admin-lang-selector__option-secondary">(Catalan)</span><span class="admin-lang-selector__option-country">Andorra, Spain</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="hy" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Հայերեն</span><span class="admin-lang-selector__option-secondary">(Armenian)</span><span class="admin-lang-selector__option-country">Armenia</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="de" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Deutsch</span><span class="admin-lang-selector__option-secondary">(German)</span><span class="admin-lang-selector__option-country">Germany, Austria +4</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="az" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Azərbaycan</span><span class="admin-lang-selector__option-secondary">(Azerbaijani)</span><span class="admin-lang-selector__option-country">Azerbaijan</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="be" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Беларуская</span><span class="admin-lang-selector__option-secondary">(Belarusian)</span><span class="admin-lang-selector__option-country">Belarus</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="ru" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Русский</span><span class="admin-lang-selector__option-secondary">(Russian)</span><span class="admin-lang-selector__option-country">Russia, Belarus +1</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="nl" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Nederlands</span><span class="admin-lang-selector__option-secondary">(Dutch)</span><span class="admin-lang-selector__option-country">Netherlands, Belgium</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="fr" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Français</span><span class="admin-lang-selector__option-secondary">(French)</span><span class="admin-lang-selector__option-country">France, Belgium +3</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="bs" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Bosanski</span><span class="admin-lang-selector__option-secondary">(Bosnian)</span><span class="admin-lang-selector__option-country">Bosnia and Herzegovina</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="hr" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Hrvatski</span><span class="admin-lang-selector__option-secondary">(Croatian)</span><span class="admin-lang-selector__option-country">Croatia, Bosnia and Herzegovina</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="sr" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Српски</span><span class="admin-lang-selector__option-secondary">(Serbian)</span><span class="admin-lang-selector__option-country">Serbia, Bosnia and Herzegovina +1</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="bg" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Български</span><span class="admin-lang-selector__option-secondary">(Bulgarian)</span><span class="admin-lang-selector__option-country">Bulgaria</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="el" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Ελληνικά</span><span class="admin-lang-selector__option-secondary">(Greek)</span><span class="admin-lang-selector__option-country">Greece, Cyprus</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="tr" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Türkçe</span><span class="admin-lang-selector__option-secondary">(Turkish)</span><span class="admin-lang-selector__option-country">Türkiye, Cyprus</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="cs" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Čeština</span><span class="admin-lang-selector__option-secondary">(Czech)</span><span class="admin-lang-selector__option-country">Czech Republic</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="da" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Dansk</span><span class="admin-lang-selector__option-secondary">(Danish)</span><span class="admin-lang-selector__option-country">Denmark</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="et" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Eesti</span><span class="admin-lang-selector__option-secondary">(Estonian)</span><span class="admin-lang-selector__option-country">Estonia</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="fi" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Suomi</span><span class="admin-lang-selector__option-secondary">(Finnish)</span><span class="admin-lang-selector__option-country">Finland</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="sv" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Svenska</span><span class="admin-lang-selector__option-secondary">(Swedish)</span><span class="admin-lang-selector__option-country">Sweden, Finland</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="ka" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">ქართული</span><span class="admin-lang-selector__option-secondary">(Georgian)</span><span class="admin-lang-selector__option-country">Georgia</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="hu" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Magyar</span><span class="admin-lang-selector__option-secondary">(Hungarian)</span><span class="admin-lang-selector__option-country">Hungary</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="is" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Íslenska</span><span class="admin-lang-selector__option-secondary">(Icelandic)</span><span class="admin-lang-selector__option-country">Iceland</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="ga" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Gaeilge</span><span class="admin-lang-selector__option-secondary">(Irish)</span><span class="admin-lang-selector__option-country">Ireland, United Kingdom</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="it" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Italiano</span><span class="admin-lang-selector__option-secondary">(Italian)</span><span class="admin-lang-selector__option-country">Italy, Switzerland +2</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="kk" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Қазақша</span><span class="admin-lang-selector__option-secondary">(Kazakh)</span><span class="admin-lang-selector__option-country">Kazakhstan</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="lv" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Latviešu</span><span class="admin-lang-selector__option-secondary">(Latvian)</span><span class="admin-lang-selector__option-country">Latvia</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="lt" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Lietuvių</span><span class="admin-lang-selector__option-secondary">(Lithuanian)</span><span class="admin-lang-selector__option-country">Lithuania</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="lb" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Lëtzebuergesch</span><span class="admin-lang-selector__option-secondary">(Luxembourgish)</span><span class="admin-lang-selector__option-country">Luxembourg</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="mt" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Malti</span><span class="admin-lang-selector__option-secondary">(Maltese)</span><span class="admin-lang-selector__option-country">Malta</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="ro" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Română</span><span class="admin-lang-selector__option-secondary">(Romanian)</span><span class="admin-lang-selector__option-country">Romania, Moldova</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="sr" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Crnogorski</span><span class="admin-lang-selector__option-secondary">(Montenegrin)</span><span class="admin-lang-selector__option-country">Montenegro</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="mk" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Македонски</span><span class="admin-lang-selector__option-secondary">(Macedonian)</span><span class="admin-lang-selector__option-country">North Macedonia</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="no" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Norsk Bokmål</span><span class="admin-lang-selector__option-secondary">(Norwegian Bokmål)</span><span class="admin-lang-selector__option-country">Norway</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="no" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Norsk Nynorsk</span><span class="admin-lang-selector__option-secondary">(Norwegian Nynorsk)</span><span class="admin-lang-selector__option-country">Norway</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="se" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Davvisámegiella</span><span class="admin-lang-selector__option-secondary">(Northern Sami)</span><span class="admin-lang-selector__option-country">Norway</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="pl" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Polski</span><span class="admin-lang-selector__option-secondary">(Polish)</span><span class="admin-lang-selector__option-country">Poland</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="pt" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Português</span><span class="admin-lang-selector__option-secondary">(Portuguese)</span><span class="admin-lang-selector__option-country">Portugal</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="sk" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Slovenčina</span><span class="admin-lang-selector__option-secondary">(Slovak)</span><span class="admin-lang-selector__option-country">Slovakia</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="sl" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Slovenščina</span><span class="admin-lang-selector__option-secondary">(Slovenian)</span><span class="admin-lang-selector__option-country">Slovenia</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="es" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Español</span><span class="admin-lang-selector__option-secondary">(Spanish)</span><span class="admin-lang-selector__option-country">Spain</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="gl" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Galego</span><span class="admin-lang-selector__option-secondary">(Galician)</span><span class="admin-lang-selector__option-country">Spain</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="eu" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Euskara</span><span class="admin-lang-selector__option-secondary">(Basque)</span><span class="admin-lang-selector__option-country">Spain</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="ca" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Valencià</span><span class="admin-lang-selector__option-secondary">(Valencian)</span><span class="admin-lang-selector__option-country">Spain</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="oc" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Aranés</span><span class="admin-lang-selector__option-secondary">(Aranese)</span><span class="admin-lang-selector__option-country">Spain</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="rm" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Rumantsch</span><span class="admin-lang-selector__option-secondary">(Romansh)</span><span class="admin-lang-selector__option-country">Switzerland</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="uk" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Українська</span><span class="admin-lang-selector__option-secondary">(Ukrainian)</span><span class="admin-lang-selector__option-country">Ukraine</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="cy" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Cymraeg</span><span class="admin-lang-selector__option-secondary">(Welsh)</span><span class="admin-lang-selector__option-country">United Kingdom</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="gd" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Gàidhlig</span><span class="admin-lang-selector__option-secondary">(Scottish Gaelic)</span><span class="admin-lang-selector__option-country">United Kingdom</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                    <li role="option" data-lang="la" aria-selected="false" class="admin-lang-selector__option" tabindex="0"><span class="admin-lang-selector__option-text"><span class="admin-lang-selector__option-native">Latina</span><span class="admin-lang-selector__option-secondary">(Latin)</span><span class="admin-lang-selector__option-country">Vatican City</span></span><svg class="admin-lang-selector__check" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg></li>
                </ul>
            </div>
        </div>

        <!-- Print Action Button -->
        <button type="button" class="btn-invoice-tool" onclick="window.print()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            <span>Print Invoice</span>
        </button>

        @if(isset($orderId) && !empty($orderId) && Route::has('admin.orders.download-order-zip'))
            <a href="{{ route('admin.orders.download-order-zip', $orderId) }}" class="btn-invoice-tool btn-invoice-tool-dark">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>Download Assets</span>
            </a>
        @endif
    </div>
</div>

<!-- Off-screen Google Translate Container (kept in DOM with layout for reliable script initialization) -->
<div id="google_translate_element" style="position: absolute; left: -9999px; top: -9999px; width: 1px; height: 1px; overflow: hidden; opacity: 0; pointer-events: none;"></div>

<script type="text/javascript">
    // Google Translate widget init
    window._gtTranslateReady = false;
    window.googleTranslateElementInit = function() {
        if (window.google && google.translate && google.translate.TranslateElement) {
            new google.translate.TranslateElement({
                pageLanguage: 'en',
                includedLanguages: 'en,sq,ca,hy,de,az,be,ru,nl,fr,bs,hr,sr,bg,el,tr,cs,da,et,fi,sv,ka,hu,is,ga,it,kk,lv,lt,lb,mt,ro,mk,no,pl,pt,sk,sl,es,gl,eu,uk,cy,gd,la,oc,rm',
                autoDisplay: false
            }, 'google_translate_element');
            window._gtTranslateReady = true;

            // After Google Translate widget initializes, apply saved language
            setTimeout(function() {
                var pending = window._pendingLangCode;
                if (pending && pending !== 'en') {
                    _doGoogleTranslate(pending);
                }
            }, 500);
        }
    };

    // Helper: trigger Google Translate combo with retry
    function _doGoogleTranslate(langCode) {
        if (langCode === 'en') {
            // Reset to English — remove translation
            var frame = document.querySelector('.goog-te-banner-frame');
            if (frame) {
                var btn = frame.contentDocument.querySelector('.goog-close-link');
                if (btn) btn.click();
            }
            // Also try the combo
            var sel = document.querySelector('.goog-te-combo');
            if (sel) {
                sel.value = 'en';
                sel.dispatchEvent(new Event('change'));
            }
            // Clear cookies
            document.cookie = 'googtrans=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT;';
            document.cookie = 'googtrans=; path=/; domain=' + window.location.hostname + '; expires=Thu, 01 Jan 1970 00:00:00 GMT;';
            return;
        }

        var attempts = 0;
        var maxAttempts = 30; // 30 * 200ms = 6 seconds max wait
        function tryTranslate() {
            var select = document.querySelector('.goog-te-combo');
            if (select) {
                select.value = langCode;
                select.dispatchEvent(new Event('change'));
            } else if (attempts < maxAttempts) {
                attempts++;
                setTimeout(tryTranslate, 200);
            } else {
                // Widget didn't load — set cookie and reload
                _setGoogTransCookie(langCode);
                window.location.reload();
            }
        }
        tryTranslate();
    }

    // Helper: set googtrans cookie for all domain variants
    function _setGoogTransCookie(langCode) {
        var domain = window.location.hostname;
        if (langCode === 'en') {
            document.cookie = 'googtrans=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT;';
            document.cookie = 'googtrans=; path=/; domain=' + domain + '; expires=Thu, 01 Jan 1970 00:00:00 GMT;';
            document.cookie = 'googtrans=; path=/; domain=.' + domain + '; expires=Thu, 01 Jan 1970 00:00:00 GMT;';
        } else {
            document.cookie = 'googtrans=/en/' + langCode + '; path=/;';
            document.cookie = 'googtrans=/en/' + langCode + '; path=/; domain=' + domain + ';';
            var hostParts = domain.split('.');
            if (hostParts.length > 1) {
                document.cookie = 'googtrans=/en/' + langCode + '; path=/; domain=.' + domain + ';';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        var trigger = document.getElementById('adminLangTrigger');
        var selector = document.getElementById('adminLangSelector');
        var dropdown = document.getElementById('adminLangDropdown');
        var searchInput = document.getElementById('adminLangSearch');
        var currentLabel = document.getElementById('adminLangCurrentLabel');
        var list = document.getElementById('adminLangList');
        var options = list ? list.querySelectorAll('.admin-lang-selector__option') : [];

        if (!trigger || !selector || !list) return;

        // Toggle Dropdown
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            var isOpen = selector.classList.toggle('is-open');
            trigger.setAttribute('aria-expanded', isOpen);
            if (isOpen && searchInput) {
                searchInput.value = '';
                filterOptions('');
                setTimeout(function() { searchInput.focus(); }, 50);
            }
        });

        // Close on outside click
        document.addEventListener('click', function(e) {
            if (!selector.contains(e.target)) {
                selector.classList.remove('is-open');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

        // Filter / Search function
        function filterOptions(term) {
            var lower = (term || '').toLowerCase().trim();
            options.forEach(function(opt) {
                var text = opt.innerText.toLowerCase();
                opt.style.display = (!lower || text.indexOf(lower) !== -1) ? 'flex' : 'none';
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                filterOptions(this.value);
            });
            searchInput.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        }

        // Update UI state for selected language
        function setActiveOption(langCode, nativeName) {
            if (currentLabel) {
                currentLabel.innerText = nativeName;
            }
            options.forEach(function(opt) {
                var optLang = opt.getAttribute('data-lang');
                var optNative = opt.querySelector('.admin-lang-selector__option-native');
                var optName = optNative ? optNative.innerText : '';
                var isMatch = (optLang === langCode && optName === nativeName);
                if (isMatch) {
                    opt.classList.add('is-active');
                    opt.setAttribute('aria-selected', 'true');
                } else {
                    opt.classList.remove('is-active');
                    opt.setAttribute('aria-selected', 'false');
                }
            });
        }

        // Apply Language function
        function switchLanguage(langCode, nativeName, userClicked) {
            // Save preference
            if (userClicked) {
                localStorage.setItem('admin_invoice_lang', langCode);
                localStorage.setItem('admin_invoice_lang_label', nativeName);
            }

            // Update UI
            setActiveOption(langCode, nativeName);

            // Set cookie
            _setGoogTransCookie(langCode);

            // Store pending lang for when Google Translate loads
            window._pendingLangCode = langCode;

            if (userClicked) {
                // User clicked — trigger translation immediately
                _doGoogleTranslate(langCode);
            }
            // For page-load init (userClicked=false), the googleTranslateElementInit
            // callback handles applying the pending language after widget is ready

            selector.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
        }

        // Option click handlers
        options.forEach(function(opt) {
            opt.addEventListener('click', function(e) {
                e.stopPropagation();
                var langCode = this.getAttribute('data-lang');
                var nativeEl = this.querySelector('.admin-lang-selector__option-native');
                var nativeName = nativeEl ? nativeEl.innerText : 'English';
                switchLanguage(langCode, nativeName, true);
            });
        });

        // Initialize from saved preference
        var savedLang = localStorage.getItem('admin_invoice_lang');
        var savedLabel = localStorage.getItem('admin_invoice_lang_label');
        if (savedLang && savedLabel && savedLang !== 'en') {
            switchLanguage(savedLang, savedLabel, false);
        } else if (savedLang === 'en' && savedLabel) {
            setActiveOption('en', savedLabel);
        } else {
            // Check cookie
            var cookieMatch = document.cookie.match(/googtrans=\/en\/([a-zA-Z\-]+)/);
            if (cookieMatch && cookieMatch[1] && cookieMatch[1] !== 'en') {
                var matchedOpt = null;
                for (var i = 0; i < options.length; i++) {
                    if (options[i].getAttribute('data-lang') === cookieMatch[1]) {
                        matchedOpt = options[i];
                        break;
                    }
                }
                if (matchedOpt) {
                    var nativeEl = matchedOpt.querySelector('.admin-lang-selector__option-native');
                    var nativeName = nativeEl ? nativeEl.innerText : cookieMatch[1];
                    switchLanguage(cookieMatch[1], nativeName, false);
                }
            }
        }
    });
</script>
<script type="text/javascript" src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

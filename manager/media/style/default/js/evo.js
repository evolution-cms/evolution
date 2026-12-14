(function (w, d, u) {
    'use strict';
    evo.tree_parent = evo.tree_parent || 0;
    evo.extended({
        frameset: 'frameset',
        minWidth: 840,
        isMobile: /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent),
        typesactions: { '16': 1, '301': 2, '78': 3, '22': 4, '102': 5, '108': 6, '3': 7, '4': 7, '6': 7, '27': 7, '61': 7, '62': 7, '63': 7, '72': 7 },
        thememodes: ['', 'lightness', 'light', 'dark', 'darkness'],
        themeColors: { lightness: '#f9f9f9', light: '#343944', dark: '#212328', darkness: '#212328' },
        tabsTimer: 0,
        popupTimer: 0,
        tabsStorageKey: 'EVO_Tabs',
        tabsCsrfToken: function () {
            var meta = d.querySelector('meta[name="csrf-token"]');
            return meta ? (meta.getAttribute('content') || '') : '';
        },
        tabsUrlForStorage: function (url) {
            return w.evoManagerTabState ? w.evoManagerTabState.storage(url, evo.tabsRestoreOptions()) : '';
        },
        tabsUrlForRestore: function (url) {
            return w.evoManagerTabState ? w.evoManagerTabState.restore(url, evo.tabsRestoreOptions()) : '';
        },
        // The address bar can hold a link from another site: it opens as a plain GET, without the token.
        tabsUrlFromAddress: function (url) {
            return w.evoManagerTabState ? w.evoManagerTabState.restore(url, Object.assign(evo.tabsRestoreOptions(), { plain: true })) : '';
        },
        tabsTitleForRestore: function (url, title) {
            return w.evoManagerTabState ? w.evoManagerTabState.restoreTitle(url, title, evo.tabsRestoreOptions(), d) : 'blank';
        },
        tabsRestoreOptions: function () {
            return { base: evo.EVO_MANAGER_URL, origin: w.location.origin, token: evo.tabsCsrfToken() };
        },
        // The address bar keeps no token, so the history entry remembers that the manager opened the page with one.
        // Only a script of this origin sets history.state: a link from another site arrives without it.
        tabsHistoryState: function (url) {
            return w.evoManagerTabState && w.evoManagerTabState.signed(url, evo.tabsRestoreOptions())
                ? { evoTabSigned: evo.tabsUrlForStorage(url) } : null;
        },
        tabsAddressSigned: function () {
            var state = w.history.state;
            return !!(state && state.evoTabSigned && state.evoTabSigned === evo.tabsUrlForStorage(w.location.href));
        },
        tabsHistoryUrl: function (url) {
            var safe = evo.tabsUrlForStorage(url);
            return safe && !evo.getActionFromUrl(safe, 2) ? '#' + safe : evo.EVO_MANAGER_URL;
        },
        tabsStore: function () {
            if (!evo.config.global_tabs || !w.localStorage) {
                return;
            }
            try {
                var row = d.querySelector('.evo-tab-row .tab-row') || (d.getElementsByClassName('evo-tab-row')[0] && d.getElementsByClassName('evo-tab-row')[0].firstElementChild);
                if (!row) {
                    return;
                }
                var tabs = [],
                    items = row.querySelectorAll('h2.tab');
                var getTabUrl = function (tab) {
                    if (!tab) {
                        return '';
                    }
                    var url = (tab.dataset && tab.dataset.url) ? tab.dataset.url : '';
                    if (!url && tab.dataset && tab.dataset.target) {
                        var page = d.getElementById(tab.dataset.target);
                        if (page && page.firstElementChild) {
                            url = page.firstElementChild.getAttribute('src') || '';
                        }
                    }
                    if (!url && tab.id) {
                        var pageId = tab.id.replace('evo-tab-', 'evo-tab-page-');
                        var pageEl = d.getElementById(pageId);
                        if (pageEl && pageEl.firstElementChild) {
                            url = pageEl.firstElementChild.getAttribute('src') || '';
                        }
                    }
                    return url;
                };
                for (var i = 0; i < items.length; i++) {
                    var tab = items[i];
                    if (tab.id === 'evo-tab-home') {
                        continue;
                    }
                    var entry = w.evoManagerTabState.remember(getTabUrl(tab), evo.tabsRestoreOptions());
                    if (!entry) {
                        continue;
                    }
                    var title = (tab.dataset && tab.dataset.title) ? tab.dataset.title : '';
                    if (!title) {
                        var titleEl = tab.querySelector('.tab-title');
                        title = titleEl ? titleEl.innerHTML : '';
                    }
                    entry.title = title;
                    tabs.push(entry);
                }
                var selected = row.querySelector('h2.tab.selected'),
                    activeUrl = getTabUrl(selected);
                if (!activeUrl) {
                    activeUrl = localStorage.getItem('page_url') || '';
                }
                if (tabs.length || activeUrl) {
                    localStorage.setItem(evo.tabsStorageKey, JSON.stringify({
                        active: w.evoManagerTabState.remember(activeUrl, evo.tabsRestoreOptions()),
                        tabs: tabs
                    }));
                } else {
                    localStorage.removeItem(evo.tabsStorageKey);
                }
            } catch (e) { }
        },
        tabsRestore: function () {
            if (!evo.config.global_tabs || !w.localStorage) {
                return false;
            }
            var raw = localStorage.getItem(evo.tabsStorageKey);
            if (!raw) {
                return false;
            }
            try {
                var data = JSON.parse(raw);
            } catch (e) {
                localStorage.removeItem(evo.tabsStorageKey);
                return false;
            }
            if (!data || ((!data.tabs || !data.tabs.length) && !data.active)) {
                return false;
            }
            var restored = false;
            if (data.tabs && data.tabs.length) {
                for (var i = 0; i < data.tabs.length; i++) {
                    var tab = data.tabs[i];
                    if (tab) {
                        var plan = w.evoManagerTabState.resume(tab, evo.tabsRestoreOptions(), d);
                        if (plan) {
                            evo.tabs(Object.assign(plan, { reload: 0, restoring: true }));
                            restored = true;
                        }
                    }
                }
            }
            if (data.active) {
                var active = data.active;
                if (active.module && data.tabs) active = data.tabs.find(function (tab) { return tab.module === active.module; }) || active;
                var activePlan = w.evoManagerTabState.resume(active, evo.tabsRestoreOptions(), d);
                if (activePlan) {
                    evo.tabs(Object.assign(activePlan, { reload: 0, restoring: true, activate: true }));
                    restored = true;
                }
            }
            return restored;
        },
        isModuleUrl: function (href) {
            if (!href) {
                return false;
            }
            href = evo.normalizeUrl(href);
            if (!href) {
                return false;
            }
            if (evo.getActionFromUrl(href) || evo.main.getQueryVariable('filemanager', href)) {
                return false;
            }
            return true;
        },
        init: function () {
            // Discard legacy unscoped state, which can belong to another login/account.
            this.tabsStorageKey = 'EVO_Tabs:' + encodeURIComponent(evo.EVO_MANAGER_URL) + ':' + evo.config.tab_restore_user;
            try { localStorage.removeItem('EVO_Tabs'); localStorage.removeItem('page_url'); } catch (error) { }
            if (!localStorage.getItem('EVO_widthSideBar')) {
                localStorage.setItem('EVO_widthSideBar', this.resizer.getDefaultWidth());
            }
            //this.tree.init();
            this.mainmenu.init();
            var href = evo.normalizeUrl(w.location.href),
                startupUrl = '',
                startupPlan = null,
                openOnLoad = false;
            if (href) {
                if (evo.getActionFromUrl(href, 2)) {
                    w.history.replaceState(null, d.title, evo.EVO_MANAGER_URL);
                } else if (evo.getActionFromUrl(href) || evo.main.getQueryVariable('filemanager', href) || evo.isModuleUrl(href)) {
                    var ownAddress = evo.tabsAddressSigned(), ownState = w.history.state;
                    startupUrl = ownAddress ? evo.tabsUrlForRestore(w.location.href) : evo.tabsUrlFromAddress(w.location.href);
                    startupPlan = w.evoManagerTabState.resume(ownAddress ? { url: w.location.href, signed: true } : w.location.href, evo.tabsRestoreOptions(), d);
                    openOnLoad = !!startupPlan;
                    w.history.replaceState(ownAddress ? ownState : null, d.title, evo.tabsHistoryUrl(w.location.href));
                }
            }
            this.resizer.init();
            this.moduleViewport.init();
            this.search.init();
            if (this.config.session_timeout > 0) {
                // twice per timeout: a session (and its resource locks) expires once its last hit is a full timeout old,
                // and browsers run timers of background tabs late
                w.setInterval(this.keepMeAlive, 1000 * 60 * this.config.session_timeout / 2);
            }
            d.addEventListener('click', this.hideDropDown, false);
            if (evo.config.global_tabs) {
                d.addEventListener('click', this.tabs, false);
                var restored = evo.tabsRestore();
                if (!restored) {
                    this.tabs({ url: '?a=2', reload: 0 });
                }
                if (openOnLoad) {
                    evo.tabs(startupPlan);
                }
            } else if (openOnLoad && startupUrl) {
                if (w.main) {
                    w.main.frameElement.src = startupUrl;
                } else {
                    evo.openWindow(startupUrl);
                }
            }
        },
        mainmenu: {
            id: 'mainMenu',
            init: function () {
                var mm = d.getElementById('mainMenu'), timer;
                if (mm.hasAttribute('data-evo-topbar')) {
                    return; // The Evo UI renderer owns its dropdowns; tree/tabs/search stay shared.
                }
                mm.addEventListener('click', function (e) {
                    var a = e.target.closest('a');
                    if (!a) {
                        return;
                    }
                    if (a.classList.contains('dropdown-toggle')) {
                        if (mm.classList.contains('show') && (a.classList.contains('selected') || !evo.isMobile && a.parentElement.classList.contains('hover'))) {
                            a.classList.remove('selected');
                            mm.classList.remove('show');
                        } else {
                            mm.querySelectorAll('.nav > li > a:not(:hover)').forEach(function (el) {
                                el.classList.remove('selected');
                            });
                            a.classList.add('selected');
                            mm.classList.add('show');
                        }
                        e.stopPropagation();
                        e.target.dataset.toggle = '#mainMenu';
                        evo.hideDropDown(e);
                    }
                    if (a.closest('ul').classList.contains('dropdown-menu') && !a.closest('li').classList.contains('dropdown-back')) {
                        mm.querySelectorAll('.nav > .active').forEach(function (el) {
                            el.classList.remove('active');
                        });
                        mm.querySelectorAll('.nav li.selected').forEach(function (el) {
                            el.classList.remove('selected');
                        });
                        a.closest('.nav > li').classList.add('active');
                        if (a.offsetParent.id) {
                            d.getElementById(a.offsetParent.id.substr(7)).classList.add('selected');
                        }
                        if ((evo.isMobile || w.innerWidth < evo.minWidth) && e.target.classList.contains('toggle')) {
                            a.parentNode.classList.add('selected');
                            e.stopPropagation();
                            e.preventDefault();
                        }
                    }
                    if (!a.classList.contains('dropdown-toggle') && !a.closest('ul').classList.contains('dropdown-menu')) {
                        mm.querySelectorAll('.nav li.active').forEach(function (el) {
                            el.classList.remove('active');
                        });
                        a.closest('.nav > li').classList.add('active');
                    }
                });
                mm.addEventListener('click', function (e) {
                    let li = e.target.closest('.nav li');
                    if (li && evo.isMobile) {
                        mm.querySelectorAll('.nav ul.selected').forEach(function (el) {
                            el.classList.remove('selected');
                        });
                    }
                });
                mm.querySelectorAll('.nav > li').forEach(function (el) {
                    el.addEventListener('mouseenter', function () {
                        mm.querySelectorAll('.nav > li.hover:not(:hover)').forEach(function (el) {
                            el.classList.remove('hover');
                        });
                        this.classList.add('hover');
                    });
                });
                mm.querySelectorAll('.nav > li li').forEach(function (el) {
                    el.addEventListener('mouseenter', function (e) {
                        var self = this, ul;
                        mm.querySelectorAll('.nav > li li.hover:not(:hover)').forEach(function (el) {
                            el.classList.remove('hover');
                        });
                        this.classList.add('hover');
                        clearTimeout(timer);
                        if (this.offsetParent.nextElementSibling && this.offsetParent.nextElementSibling.classList.contains('sub-menu')) {
                            ul = this.offsetParent.nextElementSibling;
                        } else if (this.offsetParent && this.offsetParent.classList.contains('sub-menu')) {
                            ul = this.offsetParent;
                        } else {
                            ul = d.createElement('ul');
                            ul.className = 'sub-menu dropdown-menu';
                            this.parentNode.parentNode.appendChild(ul);
                        }
                        timer = setTimeout(function () {
                            if (d.querySelector('.nav .sub-menu.show')) {
                                d.querySelector('.nav .sub-menu.show').classList.remove('show');
                            }
                            ul.style.left = self.offsetWidth + 'px';
                            if (self.classList.contains('dropdown-toggle')) {
                                if (ul.id === 'parent_' + self.id) {
                                    if (evo.isMobile) {
                                        self.parentNode.classList.add('selected');
                                    } else {
                                        self.onclick = function (e) {
                                            if (e.target.classList.contains('toggle')) {
                                                self.parentNode.classList.add('selected');
                                            }
                                        };
                                    }
                                    ul.classList.add('show');
                                } else {
                                    ul.classList.remove('show');
                                    mm.querySelectorAll('.nav ul.selected').forEach(function (el) {
                                        el.classList.remove('selected');
                                    });
                                    timer = setTimeout(function () {
                                        var href = self.firstElementChild.href && self.firstElementChild.target === 'main' ? self.firstElementChild.href.split('?')[1] + '&elements=' + self.id : '';
                                        evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', href, function (data) {
                                            if (data) {
                                                if (evo.isMobile || w.innerWidth < evo.minWidth) {
                                                    data = '<li class="dropdown-back"><span class="dropdown-item"><i class="evo-icon evo-icon-arrow-left"></i>' + evo.lang.paging_prev + '</span></li>' + data;
                                                }
                                                ul.id = 'parent_' + self.id;
                                                ul.innerHTML = data;
                                                var id = w.location.hash.substr(2).replace(/=/g, '_').replace(/&/g, '__');
                                                var el = d.getElementById(id);
                                                if (el) {
                                                    el.parentNode.classList.add('selected');
                                                    d.getElementById(el.parentNode.parentNode.id.substr(7)).classList.add('selected');
                                                }
                                                for (var i = 0; i < ul.children.length; i++) {
                                                    el = ul.children[i];
                                                    if (el.classList.contains('dropdown-back')) {
                                                        el.onclick = function (e) {
                                                            e.target.offsetParent.previousElementSibling.classList.remove('selected');
                                                            e.target.offsetParent.classList.remove('show');
                                                            e.preventDefault();
                                                            e.stopPropagation();
                                                        };
                                                    }
                                                    el.onmouseenter = function (e) {
                                                        clearTimeout(timer);
                                                        var el = e.target.offsetParent.querySelector('li.hover');
                                                        if (el) el.classList.remove('hover');
                                                        e.target.classList.add('hover');
                                                        self.classList.add('hover');
                                                        e.preventDefault();
                                                        e.stopPropagation();
                                                    };
                                                }
                                                ul.classList.add('show');
                                                if (evo.isMobile) {
                                                    if (e.target.classList.contains('dropdown-toggle')) {
                                                        self.parentNode.classList.add('selected');
                                                    }
                                                } else {
                                                    self.onclick = function (e) {
                                                        if (e.target.classList.contains('toggle')) {
                                                            self.parentNode.classList.add('selected');
                                                        }
                                                    };
                                                }
                                                setTimeout(function () {
                                                    evo.mainmenu.search(href, ul);
                                                }, 200);
                                            }
                                        });
                                    }, 85);
                                }
                            } else {
                                if (ul.classList.contains('open')) {
                                    ul.classList.remove('open');
                                    setTimeout(function () {
                                        ul.parentNode.removeChild(ul);
                                    }, 100);
                                }
                            }
                        }, 85);
                        e.preventDefault();
                    });
                });
            },
            search: function (href, ul) {
                var items,
                    input = ul.querySelector('input[name=filter]'),
                    index = -1,
                    el = null;
                if (input) {
                    if (!evo.isMobile) {
                        input.focus();
                    }
                    input.onkeyup = function (e) {
                        if (e.keyCode === 13 && ul.querySelector('.item.hover')) {
                            d.body.click();
                            //w.main.location.href = ul.querySelector('.item.hover').firstChild.href;
                            el = ul.querySelector('.item.hover').firstChild;
                            evo.tabs({ url: el.href, title: el.innerHTML });
                        } else if (e.keyCode === 38 || e.keyCode === 40) {
                            input.selectionStart = input.value.length;
                            items = ul.querySelectorAll('.item');
                            if (items.length) {
                                if (e.keyCode === 40) {
                                    index++;
                                } else {
                                    index--;
                                }
                                if (index < 0) {
                                    index = -1;
                                    el = ul.querySelector('.hover');
                                    if (el) el.classList.remove('hover');
                                } else if (index > items.length - 1) {
                                    index = items.length - 1;
                                }
                                if (index >= 0 && index < items.length) {
                                    el = ul.querySelector('.hover');
                                    if (el) el.classList.remove('hover');
                                    items[index].classList.add('hover');
                                }
                            }
                        } else {
                            evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', href + '&filter=' + input.value, function (data) {
                                index = -1;
                                ul.querySelectorAll('.item').forEach(function (el) {
                                    el.parentNode.removeChild(el);
                                });
                                ul.insertAdjacentHTML('beforeend', data);
                                ul.querySelectorAll('.item').forEach(function (el) {
                                    el.addEventListener('mouseenter', function (e) {
                                        this.parentElement.querySelectorAll('li').forEach(function (el) {
                                            el.classList.remove('hover');
                                        });
                                        this.classList.add('hover');
                                        e.stopPropagation();
                                    });
                                });
                            }, 'html');
                        }
                    };
                }
            }
        },
        search: {
            result: null,
            results: null,
            input: null,
            mask: null,
            loader: null,
            timer: 0,
            init: function () {
                this.result = d.getElementById('searchresult');
                this.input = d.getElementById('searchid');
                this.mask = d.querySelector('#searchform .mask');
                if (!this.result) {
                    this.result = d.createElement('div');
                    this.result.id = 'searchresult';
                    d.body.appendChild(this.result);
                }
                this.loader = d.createElement('i');
                this.loader.className = evo.style.icon_refresh + evo.style.icon_spin;
                this.input.parentNode.appendChild(this.loader);
                if (evo.config.global_tabs) {
                    this.input.parentNode.onsubmit = function (e) {
                        e.preventDefault();
                        this.target = 'mainsearch';
                        evo.tabs({ url: this.action, title: 'Search', name: 'mainsearch' });
                        this.submit();
                    };
                }
                var s = this;
                this.input.onkeyup = function (e) {
                    e.preventDefault();
                    clearTimeout(s.timer);
                    if (s.input.value.length !== '' && s.input.value.length > 2) {
                        s.timer = setTimeout(function () {
                            s.loader.style.display = 'block';
                            evo.get(evo.EVO_MANAGER_URL + '?a=71&ajax=1&submitok=Search&searchid=' + s.input.value, function (data) {
                                s.loader.style.display = 'none';
                                s.results = data.querySelector('.ajaxSearchResults');
                                if (s.results && s.results.innerHTML !== '') {
                                    s.result.innerHTML = s.results.outerHTML;
                                    s.open();
                                    s.result.onclick = function (e) {
                                        var t = e.target,
                                            p = t.parentNode;
                                        if (t.tagName === 'I') {
                                            evo.openWindow({
                                                title: p.innerText,
                                                id: p.id,
                                                url: p.href
                                            });
                                            e.preventDefault();
                                            e.stopPropagation();
                                        } else {
                                            var a = t.tagName === 'A' && t || p.tagName === 'A' && p;
                                            if (a) {
                                                var el = s.result.querySelector('.selected');
                                                if (el) el.className = '';
                                                a.className = 'selected';
                                                if (evo.isMobile) s.close();
                                            }
                                        }
                                    };
                                } else {
                                    s.empty();
                                }
                            }, 'document');
                        }, 300);
                    } else {
                        s.empty();
                    }
                };
                if (evo.isMobile) {
                    this.input.onblur = this.close;
                }
                this.input.onfocus = this.open;
                this.input.onclick = this.open;
                this.input.onmouseenter = this.open;
                this.result.onmouseenter = this.open;
                this.result.onmouseleave = this.close;
                this.mask.onmouseenter = this.open;
                this.mask.onmouseleave = this.close;
            },
            open: function () {
                if (evo.search.results) {
                    evo.search.result.classList.add('open');
                }
            },
            close: function () {
                evo.search.result.classList.remove('open');
            },
            empty: function () {
                evo.search.result.classList.remove('open');
                evo.search.result.innerHTML = '';
            }
        },
        main: {
            id: 'main',
            idFrame: 'mainframe',
            as: null,
            onload: function (e) {
                w.main = e.target.contentWindow || e.target.defaultView;
                evo.main.tabRow.init();
                evo.main.stopWork();
                evo.main.scrollWork();
                w.main.document.addEventListener('click', evo.hideDropDown, false);
                w.main.document.addEventListener('contextmenu', evo.main.oncontextmenu, false);
                if (evo.config.global_tabs) {
                    w.main.document.addEventListener('click', evo.tabs, false);
                }
                var url = evo.normalizeUrl(w.main.location.href);
                w.history.replaceState(evo.tabsHistoryState(url), d.title, evo.tabsHistoryUrl(url));
                if (evo.moduleViewport) {
                    evo.moduleViewport.syncFrame(e.target);
                }
                setTimeout('evo.tree.restoreTree()', 100);
            },
            oncontextmenu: function (e) {
                if (e.ctrlKey) return;
                var el = e.target;
                if (evo.user.role === 1 && /modxtv|modxplaceholder|modxattributevalue|modxchunk|modxsnippet|modxsnippetnocache/i.test(el.className)) {
                    var id = Date.now(),
                        name = el.innerText.replace(/[\[|\]|{|}|\*||\#|\+|?|\!|&|=|`|:]/g, ''),
                        type = el.className.replace(/cm-evo/, ''),
                        n = !!name.replace(/^\d+$/, '');
                    if (name && n) {
                        e.preventDefault();
                        evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', {
                            a: 'modxTagHelper',
                            name: name,
                            type: type
                        }, function (r) {
                            if (r) {
                                r = JSON.parse(r);
                                for (var k in r) {
                                    if (r.hasOwnProperty(k) && r[k].url) {
                                        // showPopup() evals this: element names may hold quotes, so pass them as JSON literals
                                        r[k]['onclick'] = 'if(event.shiftKey){evo.openWindow(' + JSON.stringify({ url: String(r[k].url) }) + ')}else{evo.popup(' + JSON.stringify({
                                            url: String(r[k].url),
                                            title: String(r.header && r.header.innerHTML || ''),
                                            width: '95%',
                                            height: '95%',
                                            margin: 0,
                                            hide: 0,
                                            hover: 0,
                                            overlay: 1,
                                            overlayclose: 0,
                                            position: 'center elements',
                                            animation: 0,
                                            icon: 'none'
                                        }) + ')}';
                                    }
                                }
                                r = JSON.stringify(r);
                                el.id = 'node' + id;
                                el.dataset.contextmenu = r;
                                evo.tree.showPopup(e, id, name);
                            }
                        });
                    }
                    e.preventDefault();
                }
            },
            tabRow: {
                init: function () {
                    var row = w.main.document.querySelector('.tab-pane > .tab-row');
                    if (row) this.build(row);
                },
                build: function (row) {
                    var rowContainer = d.createElement('div'),
                        sel = row.querySelector('.selected');
                    rowContainer.className = 'tab-row-container';
                    row.parentNode.insertBefore(rowContainer, row);
                    rowContainer.appendChild(row);
                    var p = d.createElement('i');
                    p.className = evo.style.icon_angle_left + ' prev disable';
                    p.onclick = function (e) {
                        e.stopPropagation();
                        e.preventDefault();
                        var sel = row.querySelector('.selected');
                        if (sel.previousSibling) {
                            sel.previousSibling.click();
                            evo.main.tabRow.scroll(row);
                        }
                    };
                    rowContainer.appendChild(p);
                    var n = d.createElement('i');
                    n.className = evo.style.icon_angle_right + ' next disable';
                    n.onclick = function (e) {
                        e.stopPropagation();
                        e.preventDefault();
                        var sel = row.querySelector('.selected');
                        if (sel.nextSibling) {
                            sel.nextSibling.click();
                            evo.main.tabRow.scroll(row);
                        }
                    };
                    rowContainer.appendChild(n);
                    setTimeout(function () {
                        sel = row.querySelector('.selected');
                        evo.main.tabRow.scroll(row, sel);
                        w.main.addEventListener('resize', function () {
                            evo.main.tabRow.scroll(row);
                        }, false);
                        if (sel) {
                            if (sel.previousSibling) p.classList.remove('disable');
                            if (sel.nextSibling) n.classList.remove('disable');
                        }
                    }, 100);
                    row.onclick = function (e) {
                        var sel = e.target.tagName === 'H2' ? e.target : e.target.tagName === 'SPAN' ? e.target.parentNode : null;
                        if (sel) {
                            if (sel.previousSibling) {
                                this.parentNode.querySelector('i.prev').classList.remove('disable');
                            } else {
                                this.parentNode.querySelector('i.prev').classList.add('disable');
                            }
                            if (sel.nextSibling) {
                                this.parentNode.querySelector('i.next').classList.remove('disable');
                            } else {
                                this.parentNode.querySelector('i.next').classList.add('disable');
                            }
                            evo.main.tabRow.scroll(this, sel);
                        }
                    };
                },
                scroll: function (row, sel, a) {
                    sel = sel || row.querySelector('.selected') || row.firstChild;
                    a = a || 64;
                    var c = 0,
                        elms = row.childNodes;
                    for (var i = 0; i < elms.length; i++) {
                        c += elms[i].offsetWidth;
                    }
                    if (row.scrollLeft > sel.offsetLeft) {
                        evo.animate(row, {
                            scrollLeft: sel.offsetLeft - (sel.previousSibling ? 30 : 1)
                        }, a);
                    }
                    if (sel.offsetLeft + sel.offsetWidth > row.offsetWidth + row.scrollLeft) {
                        evo.animate(row, {
                            scrollLeft: sel.offsetLeft - row.offsetWidth + sel.offsetWidth + (sel.nextSibling ? 30 : 0)
                        }, a);
                    }
                    if (c > row.offsetWidth) {
                        this.drag(row);
                    }
                },
                drag: function (row) {
                    row.onmousedown = function (e) {
                        if (e.button === 0) {
                            e.preventDefault();
                            var x = e.clientX,
                                f = row.scrollLeft;
                            row.ownerDocument.body.focus();
                            row.onmousemove = row.ownerDocument.onmousemove = function (e) {
                                if (Math.abs(e.clientX - x) > 5) {
                                    e.stopPropagation();
                                    row.scrollLeft = f - (e.clientX - x);
                                    row.ownerDocument.body.classList.add('drag');
                                }
                            };
                            row.onmouseup = row.ownerDocument.onmouseup = function (e) {
                                e.stopPropagation();
                                row.onmousemove = null;
                                row.ownerDocument.onmousemove = null;
                                row.ownerDocument.body.classList.remove('drag');
                            };
                        }
                    };
                }
            },
            work: function () {
                d.getElementById('mainloader').classList.add('show');
            },
            stopWork: function () {
                d.getElementById('mainloader').classList.remove('show');
            },
            scrollWork: function () {
                var a = w.main.frameElement.contentWindow,
                    b = evo.normalizeUrl(a.location.href),
                    c = localStorage.getItem('page_y') || 0,
                    f = localStorage.getItem('page_url') || b;
                if (((evo.getActionFromUrl(f) === evo.getActionFromUrl(b)) && (evo.main.getQueryVariable('id', f) && evo.main.getQueryVariable('id', f) === evo.main.getQueryVariable('id', b))) || (f === b)) {
                    a.scrollTo(0, c);
                }
                a.addEventListener('scroll', function () {
                    if (this.pageYOffset >= 0) {
                        localStorage.setItem('page_y', this.pageYOffset.toString());
                        localStorage.setItem('page_url', evo.tabsUrlForStorage(b));
                    }
                }, false);
            },
            getQueryVariable: function (a, b) {
                var f = '';
                if (b || typeof b === 'string') {
                    b = b.split('?');
                    b = b[1] || b[0];
                    b = b.split('&');
                    for (var i = 0; i < b.length; i++) {
                        var c = b[i].split('=');
                        if (c[0] === a) {
                            f = decodeURIComponent(c[1]);
                        }
                    }
                }
                return f;
            }
        },
        resizer: {
            dragElement: null,
            oldZIndex: 99,
            newZIndex: 999,
            left: evo.config.tree_width,
            id: 'resizer',
            switcher: 'hideMenu',
            background: 'rgba(0, 0, 0, 0.1)',
            mask: null,
            init: function () {
                if (!d.getElementById(evo.resizer.id)) {
                    return;
                }
                evo.resizer.mask = d.createElement('div');
                evo.resizer.mask.id = 'mask_resizer';
                evo.resizer.mask.style.zIndex = evo.resizer.oldZIndex;
                d.getElementById(evo.resizer.id).onmousedown = evo.resizer.onMouseDown;
                d.getElementById(evo.resizer.id).onmouseup = evo.resizer.mask.onmouseup = evo.resizer.onMouseUp;
                if (evo.isMobile) {
                    var x, y, tree = d.getElementById('tree'), h = tree.offsetWidth;
                    d.getElementById('frameset').appendChild(evo.resizer.mask);
                    w.addEventListener('touchstart', function (e) {
                        if (!/tab|tab\-row|tab\-row\-container/.test(e.target.className || e.target.offsetParent.className)) {
                            x = e.changedTouches[0].clientX;
                            y = e.changedTouches[0].clientY;
                            this.swipe = true;
                            this.sidebar = !d.body.classList.contains('sidebar-closed');
                        } else {
                            this.swipe = false;
                        }
                    }, false);
                    w.addEventListener('touchmove', function (e) {
                        if (d.getElementById('mainMenu').classList.contains('show')) {
                            return;
                        }
                        var touch = e.changedTouches[0];
                        tree.style.transition = 'none';
                        tree.style.WebkitTransition = 'none';
                        evo.resizer.mask.style.transition = 'none';
                        evo.resizer.mask.style.WebkitTransition = 'none';
                        evo.resizer.mask.style.visibility = 'visible';
                        var ax = touch.clientX - x;
                        var ay = touch.clientY - y;
                        if (Math.abs(ax) > Math.abs(ay) && this.swipe) {
                            if (ax < 0 && this.sidebar) {
                                if (Math.abs(ax) > h) ax = -h;
                                tree.style.transform = 'translate3d(' + ax + 'px, 0, 0)';
                                tree.style.WebkitTransform = 'translate3d(' + ax + 'px, 0, 0)';
                                evo.resizer.mask.style.opacity = (0.5 - 0.5 / -h * ax).toFixed(2);
                                if (Math.abs(ax) > h / 3) {
                                    this.swipe = 'left';
                                } else {
                                    this.swipe = 'right';
                                }
                            } else if (ax > 0 && !this.sidebar) {
                                if (Math.abs(ax) > h) ax = h;
                                tree.style.transform = 'translate3d(' + -(h - ax) + 'px, 0, 0)';
                                tree.style.WebkitTransform = 'translate3d(' + -(h - ax) + 'px, 0, 0)';
                                evo.resizer.mask.style.opacity = (0.5 / h * ax).toFixed(2);
                                if (Math.abs(ax) > h / 3) {
                                    this.swipe = 'right';
                                } else {
                                    this.swipe = 'left';
                                }
                            }
                        }
                    }, false);
                    w.addEventListener('touchend', function () {
                        if (this.swipe === 'left') {
                            d.body.classList.add('sidebar-closed');
                            evo.resizer.setWidth(0);
                        }
                        if (this.swipe === 'right') {
                            d.body.classList.remove('sidebar-closed');
                            evo.resizer.setWidth(h);
                        }
                        tree.style.cssText = '';
                        evo.resizer.mask.style.cssText = '';
                    }, false);
                }
            },
            onMouseDown: function (e) {
                e = e || w.event;
                evo.resizer.dragElement = e.target !== null ? e.target : e.srcElement;
                if ((e.buttons === 1 || e.button === 0) && evo.resizer.dragElement.id === evo.resizer.id) {
                    evo.resizer.oldZIndex = evo.resizer.dragElement.style.zIndex;
                    evo.resizer.dragElement.style.zIndex = evo.resizer.newZIndex;
                    evo.resizer.dragElement.style.background = evo.resizer.background;
                    localStorage.setItem('EVO_widthSideBar', evo.resizer.dragElement.offsetLeft > 0 ? evo.resizer.dragElement.offsetLeft : 0);
                    d.body.appendChild(evo.resizer.mask);
                    d.onmousemove = evo.resizer.onMouseMove;
                    d.body.focus();
                    d.body.classList.add('resizer_move');
                    d.onselectstart = function () {
                        return false;
                    };
                    evo.resizer.dragElement.ondragstart = function () {
                        return false;
                    };
                    return false;
                }
            },
            onMouseMove: function (e) {
                e = e || w.event;
                if (e.clientX > 0) {
                    evo.resizer.left = e.clientX;
                } else {
                    evo.resizer.left = 0;
                }
                evo.resizer.dragElement.style.left = evo.pxToRem(evo.resizer.left) + 'rem';
                d.getElementById('tree').style.width = evo.pxToRem(evo.resizer.left) + 'rem';
                d.getElementById('main').style.left = evo.pxToRem(evo.resizer.left) + 'rem';
                if (e.clientX < -2 || e.clientY < -2) {
                    evo.resizer.onMouseUp(e);
                }
            },
            onMouseUp: function (e) {
                if (evo.resizer.dragElement !== null && e.button === 0 && evo.resizer.dragElement.id === evo.resizer.id) {
                    if (e.clientX > 0) {
                        d.body.classList.remove('sidebar-closed');
                        evo.resizer.left = e.clientX;
                        if (evo.moduleViewport && evo.moduleViewport.hiddenByModule) {
                            evo.moduleViewport.manualTreeVisible = true;
                        }
                    } else {
                        d.body.classList.add('sidebar-closed');
                        evo.resizer.left = 0;
                        if (evo.moduleViewport) {
                            evo.moduleViewport.manualTreeVisible = false;
                        }
                    }
                    d.cookie = 'EVO_widthSideBar=' + evo.pxToRem(evo.resizer.left);
                    evo.resizer.dragElement.style.zIndex = evo.resizer.oldZIndex;
                    evo.resizer.dragElement.style.background = '';
                    evo.resizer.dragElement.ondragstart = null;
                    evo.resizer.dragElement = null;
                    d.body.classList.remove('resizer_move');
                    d.body.removeChild(evo.resizer.mask);
                    d.onmousemove = null;
                    d.onselectstart = null;
                }
            },
            toggle: function () {
                if (evo.isMobile || w.innerWidth <= evo.minWidth) {
                    if (d.body.classList.contains('sidebar-closed')) {
                        d.body.classList.remove('sidebar-closed');
                        if (evo.moduleViewport) {
                            evo.moduleViewport.manualTreeVisible = true;
                        }
                        localStorage.setItem('EVO_widthSideBar', 0);
                        d.cookie = 'EVO_widthSideBar=' + evo.pxToRem(parseInt(d.getElementById('tree').offsetWidth));
                    } else {
                        localStorage.setItem('EVO_widthSideBar', parseInt(d.getElementById('tree').offsetWidth));
                        d.body.classList.add('sidebar-closed');
                        if (evo.moduleViewport) {
                            evo.moduleViewport.manualTreeVisible = false;
                        }
                        d.cookie = 'EVO_widthSideBar=0';
                    }
                } else {
                    var p = d.getElementById('tree').offsetWidth !== 0 ? 0 : parseInt(localStorage.getItem('EVO_widthSideBar')) || evo.resizer.getDefaultWidth();
                    evo.resizer.setWidth(p);
                    if (evo.moduleViewport) {
                        evo.moduleViewport.manualTreeVisible = p > 0;
                    }
                }
            },
            setWidth: function (a) {
                if (a > 0) {
                    localStorage.setItem('EVO_widthSideBar', 0);
                    d.body.classList.remove('sidebar-closed');
                } else {
                    localStorage.setItem('EVO_widthSideBar', parseInt(d.getElementById('tree').offsetWidth));
                    d.body.classList.add('sidebar-closed');
                }
                d.cookie = 'EVO_widthSideBar=' + evo.pxToRem(a);
                d.getElementById('tree').style.width = evo.pxToRem(a) + 'rem';
                d.getElementById('resizer').style.left = evo.pxToRem(a) + 'rem';
                d.getElementById('main').style.left = evo.pxToRem(a) + 'rem';
            },
            getDefaultWidth: function () {
                return evo.remToPx(evo.config.tree_width_default || evo.config.tree_width || 18);
            },
            setDefaultWidth: function () {
                evo.resizer.setWidth(evo.resizer.getDefaultWidth());
            },
            closeDrawer: function () {
                if (w.innerWidth <= evo.minWidth && d.body && !d.body.classList.contains('sidebar-closed')) {
                    evo.resizer.toggle();
                }
            }
        },
        // Allows manager modules to request a full-width workspace while their tab is active.
        moduleViewport: {
            restoreWidth: 0,
            hiddenByModule: false,
            manualTreeVisible: false,
            syncTimer: null,
            init: function () {
                var self = this;
                var main = d.getElementById('main');

                d.addEventListener('click', function (event) {
                    if (event.target.closest('.evo-tab-row') || event.target.closest('#mainMenu')) {
                        self.scheduleSync();
                    }
                }, true);

                d.addEventListener('load', function (event) {
                    if (event.target && event.target.tagName === 'IFRAME') {
                        self.scheduleSync();
                    }
                }, true);

                if (main && w.MutationObserver) {
                    new MutationObserver(function () {
                        self.scheduleSync();
                    }).observe(main, {
                        subtree: true,
                        attributes: true,
                        attributeFilter: ['class']
                    });
                }
            },
            getActiveFrame: function () {
                var page = d.querySelector('.evo-tab-page.show');
                var frame = page ? page.querySelector('iframe') : null;

                return frame || d.getElementById(evo.main.idFrame);
            },
            wantsHiddenTree: function (frame) {
                var frameWindow;
                var frameDocument;

                try {
                    frameWindow = frame && frame.contentWindow;
                    frameDocument = frame && (frame.contentDocument || frameWindow.document);
                } catch (e) {
                    return false;
                }

                // A frame that is between documents answers contentDocument
                // with a document that has no documentElement yet, and the
                // sync runs on timers (0/120/450ms) that land squarely in that
                // window - so every step here is checked before it is read.
                var root = frameDocument && frameDocument.documentElement;
                var body = frameDocument && frameDocument.body;

                return !!(
                    frameWindow &&
                    (
                        frameWindow.__evoHideManagerTree === true ||
                        (root && root.dataset && root.dataset.managerTree === 'hidden') ||
                        (body && body.dataset && body.dataset.managerTree === 'hidden')
                    )
                );
            },
            getTreeWidth: function () {
                var tree = d.getElementById('tree');

                return tree ? tree.offsetWidth : 0;
            },
            hideTree: function () {
                if (this.manualTreeVisible) {
                    return;
                }

                var width = this.getTreeWidth();

                if (width > 0 && evo.resizer && typeof evo.resizer.setWidth === 'function') {
                    this.restoreWidth = width;
                    evo.resizer.setWidth(0);
                    this.hiddenByModule = true;
                }
            },
            restoreTree: function () {
                var width = this.restoreWidth || evo.resizer.getDefaultWidth();

                if (evo.resizer && typeof evo.resizer.setWidth === 'function') {
                    if (width > 0) {
                        evo.resizer.setWidth(width);
                    } else if (typeof evo.resizer.setDefaultWidth === 'function') {
                        evo.resizer.setDefaultWidth();
                    }
                }

                this.hiddenByModule = false;
                this.manualTreeVisible = false;
                this.restoreWidth = 0;
            },
            sync: function () {
                this.syncFrame(this.getActiveFrame());
            },
            syncFrame: function (frame) {
                if (this.wantsHiddenTree(frame)) {
                    if (!this.manualTreeVisible) {
                        this.hideTree();
                    }
                } else if (this.hiddenByModule) {
                    this.restoreTree();
                } else {
                    this.manualTreeVisible = false;
                }
            },
            scheduleSync: function () {
                var self = this;

                w.clearTimeout(this.syncTimer);
                this.syncTimer = w.setTimeout(function () {
                    self.sync();
                }, 0);

                w.setTimeout(function () {
                    self.sync();
                }, 120);

                w.setTimeout(function () {
                    self.sync();
                }, 450);
            },
            requestHiddenTree: function (frameWindow) {
                if (frameWindow) {
                    frameWindow.__evoHideManagerTree = true;
                }

                this.hideTree();
            }
        },
        tree: {
            ctx: null,
            rpcNode: null,
            itemToChange: '',
            selectedObjectName: null,
            selectedObject: 0,
            selectedObjectDeleted: 0,
            selectedObjectUrl: '',
            drag: false,
            deleted: [],
            init: function () {
                this.restoreTree();
            },
            draggable: function () {
                if (evo.permission.dragndropdocintree) {
                    var els = d.querySelectorAll('.treeRoot a:not(.empty)');
                    for (var i = 0; i < els.length; i++) {
                        var el = els[i];
                        el.onmousedown = this.onmousedown;
                        el.ondragstart = this.ondragstart;
                    }
                    this.initDropTargets();
                }
            },
            onmousedown: function (e) {
                if (e.ctrlKey) {
                    this.parentNode.removeAttribute('draggable');
                    return true;
                } else {
                    var roles = this.dataset.roles + (this.parentNode.parentNode.id !== 'treeRoot0' ? this.parentNode.parentNode.previousSibling.dataset.roles : '');
                    var checked_group = false;
                    if (roles != '') {
                        checked_group = roles.split(',').map(Number).filter(function (role) {
                            return ~evo.user.groups.indexOf(parseInt(role));
                        }).length;
                    } else {
                        checked_group = true;
                    }
                    var draggable = roles && evo.user.role !== 1 ? checked_group : true;
                    evo.tree.itemToChange = this.dataset.id || this.parentNode.id.replace('node', '');
                    evo.tree.selectedObjectName = this.dataset.titleEsc;
                    if (draggable) {
                        this.parentNode.draggable = true;
                        this.parentNode.ondragstart = evo.tree.ondragstart;
                        this.parentNode.ondragend = evo.tree.ondragend;
                    } else {
                        this.parentNode.draggable = false;
                        this.parentNode.ondragstart = function () {
                            return false;
                        };
                    }
                }
            },
            ondragstart: function (e) {
                // set only while a tree node is dragged, so files dragged in from outside move nothing
                evo.tree.dragId = this.id.substr(4);
                e.dataTransfer.effectAllowed = modxTreeDropHelper.DROP_EFFECT;
                e.dataTransfer.setData('text', this.id.substr(4));
            },
            ondragend: function () {
                evo.tree.dragId = null;
                evo.tree.clearDropTarget();
            },
            isBlockedDropTarget: function (target) {
                return !!(w.modxTreeDropGuardHelper && !w.modxTreeDropGuardHelper.canDropIntoTarget(target));
            },
            // nodes the current user may not create or move a resource into
            isBlockedParentTarget: function (node) {
                return !!(w.modxTreeParentGuardHelper && w.modxTreeParentGuardHelper.isBlockedParentTarget(node));
            },
            setNodeLevel: function (node, level) {
                node.firstChild.querySelector('.indent').innerHTML = '<i></i>'.repeat(Math.max(0, level));
            },
            // parent id of the folder (or tree root) that holds the node of this anchor
            parentIdOf: function (anchor) {
                var holder = anchor.parentNode.parentNode;
                if (/node/.test(holder.parentNode.id)) {
                    return parseInt(holder.parentNode.id.substr(4));
                }
                return /treeRoot/.test(holder.id) ? parseInt(holder.id.substr(8)) : 0;
            },
            // One dragover / drop handler for the whole tree. Every place inside it maps to a position the
            // resource can move to, so a drag never shows "no drop" over the tree:
            //   before / into / after  a row (after an expanded folder's row = its first child)
            //   aftertree              after a row and everything below it
            //   end                    the end of the tree root (node null)
            initDropTargets: function () {
                var holder = d.getElementById('treeHolder');
                if (!holder || holder.dataset.dropTargets) {
                    return;
                }
                holder.dataset.dropTargets = '1';
                var ondrag = function (e) {
                    var dragged = evo.tree.dragId && d.getElementById('node' + evo.tree.dragId);
                    if (!dragged) {
                        return;
                    }
                    e.preventDefault();
                    evo.tree.cancelDropTargetClear();
                    var target = evo.tree.resolveDropTarget(e, dragged);
                    if (target) {
                        evo.tree.setDropTarget(target.node, target.zone);
                    }
                    // elsewhere in the tree (plugin output, the loader) the last position stays
                    e.dataTransfer.dropEffect = evo.tree.dropZone ? modxTreeDropHelper.DROP_EFFECT : 'none';
                };
                holder.addEventListener('dragenter', ondrag);
                holder.addEventListener('dragover', ondrag);
                holder.addEventListener('dragleave', function (e) {
                    if (e.relatedTarget && holder.contains(e.relatedTarget)) {
                        return;
                    }
                    // relatedTarget is null when leaving for the main frame, and in some browsers on every move,
                    // so the marker goes only if no dragover inside the tree follows
                    evo.tree.scheduleDropTargetClear(e.relatedTarget ? 0 : 400);
                });
                holder.addEventListener('drop', function (e) {
                    if (evo.tree.dragId) {
                        e.preventDefault();
                        evo.tree.dropOnTarget();
                    }
                });
            },
            resolveDropTarget: function (e, dragged) {
                var holder = d.getElementById('treeHolder');
                var root = d.getElementById('treeRoot0');
                var element = e.target.nodeType === 1 ? e.target : e.target.parentNode;
                var firstRootNode = root ? root.querySelector(':scope > [id^="node"]') : null;
                if (element === holder) {
                    return firstRootNode ? { node: null, zone: 'end' } : null;
                }
                if (element.closest('#node0')) {
                    // the site root row: first place at the root
                    return firstRootNode ? evo.tree.positionOn(firstRootNode.firstChild, 0, dragged) : null;
                }
                var anchor = element.closest('.treeRoot a');
                if (!anchor) {
                    return null;
                }
                if (anchor.classList.contains('empty')) {
                    // the "empty folder" row: into that folder
                    var folder = anchor.parentNode.parentNode.previousElementSibling;
                    return folder ? evo.tree.positionOn(folder, null, dragged) : null;
                }
                return evo.tree.positionOn(anchor, e.clientY - anchor.getBoundingClientRect().top, dragged);
            },
            // offset null = the middle of the row
            positionOn: function (anchor, offset, dragged) {
                var node = anchor.parentNode;
                var height = anchor.getBoundingClientRect().height;
                if (offset === null) {
                    offset = height / 2;
                }
                if (dragged.contains(node)) {
                    // its own row or one below it: before or after itself, where it already is
                    return { node: dragged, zone: node === dragged && offset < height / 2 ? 'before' : 'aftertree' };
                }
                // nothing goes into a deleted resource, but next to it is fine
                var canDropInto = !evo.tree.isBlockedDropTarget(anchor);
                var zone = modxTreeDropHelper.getDropZone(offset, height, canDropInto);
                return { node: node, zone: canDropInto || zone === 'before' ? zone : 'aftertree' };
            },
            setDropTarget: function (node, zone) {
                var prev = evo.tree.dropNode;
                var root = d.getElementById('treeRoot0');
                var cls = { before: 'dragbefore', into: 'dragenter', after: 'dragafter', aftertree: 'dragafter' }[zone];
                if (prev && prev !== node) {
                    prev.classList.remove('dragbefore', 'dragenter', 'dragafter');
                }
                evo.tree.dropNode = node;
                evo.tree.dropZone = zone;
                if (node && !node.classList.contains(cls)) {
                    node.classList.remove('dragbefore', 'dragenter', 'dragafter');
                    node.classList.add(cls);
                }
                if (root) {
                    root.classList.toggle('dragend', !node);
                }

                var anchor = node ? node.firstChild : root.querySelector(':scope > [id^="node"] > a');
                var rect = anchor.getBoundingClientRect();
                var indent = anchor;
                var y = rect.bottom;
                if (zone === 'end') {
                    y = root.getBoundingClientRect().bottom;
                } else if (zone === 'before') {
                    y = rect.top;
                } else if (zone === 'into') {
                    y = rect.top + rect.height / 2;
                } else if (zone === 'aftertree') {
                    y = node.getBoundingClientRect().bottom;
                } else {
                    // the first child's level, which is where the resource goes
                    indent = modxTreeDropHelper.getFirstChildNode(anchor) || node;
                    indent = indent.firstChild || indent;
                }
                evo.tree.showDropMarker(indent.querySelector('.indent'), y, zone !== 'into');
            },
            clearDropTarget: function () {
                var root = d.getElementById('treeRoot0');
                var marker = d.getElementById('treeDropMarker');
                evo.tree.cancelDropTargetClear();
                if (evo.tree.dropNode) {
                    evo.tree.dropNode.classList.remove('dragbefore', 'dragenter', 'dragafter');
                }
                evo.tree.dropNode = null;
                evo.tree.dropZone = null;
                if (root) {
                    root.classList.remove('dragend');
                }
                if (marker) {
                    marker.className = '';
                }
            },
            scheduleDropTargetClear: function (delay) {
                evo.tree.cancelDropTargetClear();
                evo.tree.dropClearTimer = setTimeout(evo.tree.clearDropTarget, delay);
            },
            cancelDropTargetClear: function () {
                clearTimeout(evo.tree.dropClearTimer);
            },
            // one marker over the tree: a row clips its own overflow, so a marker drawn inside it cannot sit on its edge
            showDropMarker: function (indent, y, line) {
                var holder = d.getElementById('treeHolder');
                var marker = d.getElementById('treeDropMarker');
                if (!holder || !indent) {
                    return;
                }
                if (!marker) {
                    marker = d.createElement('div');
                    marker.id = 'treeDropMarker';
                    holder.appendChild(marker);
                }
                var box = holder.getBoundingClientRect();
                marker.style.top = Math.round(y - box.top + holder.scrollTop) + 'px';
                marker.style.left = Math.round(indent.getBoundingClientRect().right - box.left + holder.scrollLeft) + 'px';
                marker.className = line ? 'visible line' : 'visible';
            },
            dropOnTarget: function () {
                var node = evo.tree.dropNode;
                var zone = evo.tree.dropZone;
                var id = evo.tree.dragId;
                var el = id && d.getElementById('node' + id);
                var root = d.getElementById('treeRoot0');
                evo.tree.clearDropTarget();
                evo.tree.dragId = null;
                // before or after itself leaves it where it is
                if (!el || !zone || node === el) {
                    return;
                }
                // checked before the tree changes: a drop into a document takes the row out of the page
                if (el.firstChild.dataset.nomove == 1) {
                    alert(evo.lang.error_no_privileges);
                    return;
                }
                el.removeAttribute('draggable');

                if (zone === 'end') {
                    evo.tree.setNodeLevel(el, 0);
                    root.appendChild(el);
                    evo.tree.ondragupdate(null, id, 0, modxTreeDropHelper.collectMenuIndex(root.children));
                    return;
                }

                var anchor = node.firstChild;
                var parent = evo.tree.parentIdOf(anchor);
                var level = parseInt(anchor.dataset.level);
                var siblings = node.parentNode;
                var firstChild = zone === 'after' ? modxTreeDropHelper.getFirstChildNode(anchor) : null;
                if (zone === 'into' || firstChild) {
                    parent = parseInt(node.id.substr(4));
                    level++;
                    // the tree reloads after the move: show the target opened, with the resource in it
                    evo.openedArray[parent] = 1;
                }
                evo.tree.setNodeLevel(el, level);

                if (firstChild) {
                    siblings = firstChild.parentNode;
                    siblings.insertBefore(el, firstChild);
                } else if (zone === 'after' || zone === 'aftertree') {
                    siblings.insertBefore(el, node.nextSibling);
                } else if (zone === 'before') {
                    siblings.insertBefore(el, node);
                } else if (anchor.nextSibling) {
                    siblings = modxTreeDropHelper.moveNodeIntoFolder(anchor, el).container;
                } else {
                    siblings = null;
                    el.parentNode.removeChild(el);
                    node.querySelector('.icon').innerHTML = parseInt(anchor.dataset.private) ? evo.style.tree_folder_secure : evo.style.tree_folder;
                }
                evo.tree.ondragupdate(anchor, id, parent, siblings ? modxTreeDropHelper.collectMenuIndex(siblings.children) : []);
            },
            ondragupdate: function (a, id, parent, menuindex) {
                var moved = d.querySelector('#node' + id + ' > a');
                if (moved && moved.dataset.nomove == 1) {
                    alert(evo.lang.error_no_privileges);
                    evo.tree.restoreTree();
                    return;
                }
                // a is null for a drop on the tree root, which carries no roles
                let roles = a ? a.dataset.roles + (!a.parentNode.parentNode.classList.contains('treeRoot') ? a.parentNode.parentNode.previousSibling.dataset.roles : '') : '';
                let checked_group = false;
                if (roles != '') {
                    checked_group = roles.split(',').map(Number).filter(function (role) {
                        return ~evo.user.groups.indexOf(parseInt(role));
                    }).length;
                } else {
                    let checked_group = true;
                }
                if (!(roles && evo.user.role !== 1 ? checked_group : true)) {
                    alert(evo.lang.error_no_privileges);
                    evo.tree.restoreTree();
                    return;
                }
                evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', {
                    a: 'movedocument',
                    id: id,
                    parent: parent,
                    menuindex: menuindex
                }, function (r) {
                    if (r && r.errors) evo.alert(r.errors);
                    evo.tree.restoreTree(true);
                }, 'json');
                var b = evo.normalizeUrl(w.main.frameElement.contentWindow.location.href);
                if (evo.getActionFromUrl(b, 27) && parseInt(evo.main.getQueryVariable('id', b)) === parseInt(id)) {
                    var index = menuindex.indexOf(id),
                        elMenuIndex = w.main.document.querySelector('#documentPane input[name=menuindex]'),
                        elParent = w.main.document.querySelector('#documentPane input[name=parent]'),
                        elParentName = w.main.document.querySelector('#documentPane #parentName');
                    if (elMenuIndex && index >= 0) elMenuIndex.value = index;
                    if (elParent && elParentName) {
                        elParent.value = parent;
                        elParentName.innerHTML = parent + ' (' + evo.escapeHtml(d.querySelector('#node' + parent + ' > a').dataset.titleEsc) + ')';
                    }
                }
            },
            toggleTheme: function () {
                var a, b = 1, myCodeMirrors = w.main.myCodeMirrors, key, themeColor, themeColorMeta, frames;
                if (typeof localStorage['EVO_themeMode'] === 'undefined') {
                    localStorage['EVO_themeMode'] = evo.config.theme_mode;
                }
                if (evo.thememodes[parseInt(localStorage['EVO_themeMode']) + 1]) {
                    b = parseInt(localStorage['EVO_themeMode']) + 1;
                }
                a = evo.thememodes[b];

                function syncDocumentTheme(doc) {
                    if (!doc || !doc.body) {
                        return;
                    }
                    for (key in evo.thememodes) {
                        if (evo.thememodes[key]) {
                            doc.documentElement.classList.remove(evo.thememodes[key]);
                            doc.body.classList.remove(evo.thememodes[key]);
                        }
                    }
                    doc.documentElement.classList.add(a);
                    doc.body.classList.add(a);
                }

                syncDocumentTheme(d);
                frames = d.querySelectorAll('iframe');
                for (key = 0; key < frames.length; key++) {
                    try {
                        syncDocumentTheme(frames[key].contentDocument);
                    } catch (error) {
                    }
                }
                themeColor = evo.themeColors[a] || evo.themeColors.light;
                themeColorMeta = d.querySelector('meta[name="theme-color"]');
                if (themeColorMeta) {
                    themeColorMeta.setAttribute('content', themeColor);
                }
                d.cookie = 'EVO_themeMode=' + b;
                localStorage['EVO_themeMode'] = b;
                if (typeof myCodeMirrors !== 'undefined') {
                    for (key in myCodeMirrors) {
                        if (myCodeMirrors.hasOwnProperty(key)) {
                            if (~a.indexOf('dark')) {
                                w.main.document.getElementsByName(key)[0].nextElementSibling.classList.add('cm-s-' + myCodeMirrors[key].options.darktheme);
                                w.main.document.getElementsByName(key)[0].nextElementSibling.classList.remove('cm-s-' + myCodeMirrors[key].options.defaulttheme);
                            } else {
                                w.main.document.getElementsByName(key)[0].nextElementSibling.classList.remove('cm-s-' + myCodeMirrors[key].options.darktheme);
                                w.main.document.getElementsByName(key)[0].nextElementSibling.classList.add('cm-s-' + myCodeMirrors[key].options.defaulttheme);
                            }
                        }
                    }
                }
            },
            toggleNode: function (e, id) {
                e = e || w.event;
                if (e.ctrlKey) return;
                e.stopPropagation();
                var el = d.getElementById('node' + id).firstChild;
                let rpcNode = el.nextSibling;
                var toggle = el.querySelector('.toggle'),
                    icon = el.querySelector('.icon');
                if (rpcNode.innerHTML === '') {
                    if (toggle) toggle.innerHTML = el.dataset.iconCollapsed;
                    icon.innerHTML = el.dataset.iconFolderOpen;
                    var rpcNodeText = rpcNode.innerHTML,
                        loadText = evo.lang.loading_doc_tree;
                    evo.openedArray[id] = 1;
                    if (rpcNodeText === '' || rpcNodeText.indexOf(loadText) > 0) {
                        var folderState = this.getFolderState();
                        d.getElementById('treeloader').classList.add('visible');
                        evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', 'a=1&f=nodes&indent=' + el.dataset.indent + '&parent=' + id + '&expandAll=' + el.dataset.expandall + folderState, function (r) {
                            evo.tree.rpcLoadData(r, rpcNode);
                            evo.tree.draggable();
                        });
                    }
                    this.saveFolderState();
                } else {
                    if (toggle) toggle.innerHTML = el.dataset.iconExpanded;
                    icon.innerHTML = el.dataset.iconFolderClose;
                    delete evo.openedArray[id];
                    rpcNode.style.overflow = 'hidden';
                    evo.animate(rpcNode.firstChild, {
                        marginTop: -rpcNode.offsetHeight
                    }, 64, function () {
                        this.parentNode.innerHTML = '';
                    });
                    this.saveFolderState();
                }
                e.preventDefault();
            },
            rpcLoadData: function (a, rpcNode = null) {
                if (rpcNode !== null) {
                    let el;
                    rpcNode.innerHTML = typeof a === 'object' ? a.responseText : a;
                    rpcNode.loaded = true;
                    if (rpcNode.firstChild.tagName === 'DIV') {
                        if (rpcNode.classList.contains('treeRoot')) {
                            el = d.getElementById('binFull');
                            if (el) {
                                this.showBin(true);
                            } else {
                                this.showBin(false);
                            }
                        } else {
                            rpcNode.style.overflow = 'hidden';
                            rpcNode.firstElementChild.style.marginTop = -rpcNode.offsetHeight + 'px';
                            evo.animate(rpcNode.firstChild, {
                                marginTop: 0
                            }, 64);
                        }
                        d.getElementById('treeloader').classList.remove('visible');
                    } else {
                        el = d.getElementById('loginfrm');
                        if (el) {
                            rpcNode.parentNode.removeChild(rpcNode);
                            w.location.href = evo.EVO_MANAGER_URL;
                        }
                    }
                }
            },
            treeAction: function (e, id, title) {
                if (e.ctrlKey) return;
                var el = d.getElementById('node' + id).firstChild,
                    treepageclick = el.dataset.treepageclick,
                    showchildren = parseInt(el.dataset.showchildren),
                    openfolder = parseInt(el.dataset.openfolder);
                title = title || el.dataset && el.dataset.titleEsc;
                if (tree.ca === 'move') {
                    if (this.isBlockedParentTarget(el)) {
                        e.preventDefault();
                        alert(evo.lang.access_permission_parent_denied);
                        return;
                    }
                    try {
                        this.setSelectedByContext(id);
                        w.main.setMoveValue(id, title);
                    } catch (oException) {
                        alert(evo.lang.unable_set_parent);
                    }
                }
                if (tree.ca === 'open' || tree.ca === '') {
                    if (id === 0) {
                        href = '?a=2';
                    } else {
                        var href = '';
                        if (!isNaN(treepageclick) && isFinite(treepageclick)) {
                            href = '?a=' + treepageclick + '&r=1&id=' + id + (openfolder === 0 ? this.getFolderState() : '');
                        } else {
                            href = treepageclick;
                        }
                        if (openfolder === 2) {
                            if (showchildren !== 1) {
                                href = '';
                            }
                            this.toggleNode(e, id);
                        }
                    }
                    if (href) {
                        if (e.shiftKey) {
                            w.getSelection().removeAllRanges();
                            evo.openWindow(href);
                            this.restoreTree();
                        } else {
                            evo.tabs({ url: evo.EVO_MANAGER_URL + href, title: evo.escapeHtml(title) + '<small>(' + id + ')</small>' });
                        }
                    }
                    this.itemToChange = id;
                    this.setSelected(id);
                }
                if (tree.ca === 'parent') {
                    if (this.isBlockedParentTarget(el)) {
                        e.preventDefault();
                        alert(evo.lang.access_permission_parent_denied);
                        return;
                    }
                    try {
                        this.setSelectedByContext(id);
                        w.main.setParent(id, title);
                    } catch (oException) {
                        alert(evo.lang.unable_set_parent);
                    }
                }
                if (tree.ca === 'link') {
                    try {
                        this.setSelectedByContext(id);
                        w.main.setLink(id);
                    } catch (oException) {
                        alert(evo.lang.unable_set_link);
                    }
                }
                e.preventDefault();
            },
            showPopup: function (e, id, title) {
                if (e.ctrlKey) return;
                e.preventDefault();
                var tree = d.getElementById('tree'),
                    el = d.getElementById('node' + id) || e.target,
                    x = 0,
                    y = 0;
                if (el.firstChild && el.firstChild.dataset && el.firstChild.dataset.contextmenu) {
                    el = el.firstChild;
                }
                if (el) {
                    if (el.dataset.contextmenu) {
                        e.target.dataset.toggle = '#contextmenu';
                        evo.hideDropDown(e);
                        this.ctx = d.createElement('div');
                        this.ctx.id = 'contextmenu';
                        this.ctx.className = 'dropdown-menu';
                        d.getElementById(evo.frameset).appendChild(this.ctx);
                        this.setSelectedByContext(id);
                        var dataJson = JSON.parse(el.dataset.contextmenu);
                        for (var key in dataJson) {
                            if (dataJson.hasOwnProperty(key)) {
                                var item = d.createElement('div');
                                for (var k in dataJson[key]) {
                                    if (dataJson[key].hasOwnProperty(k)) {
                                        if (k.substring(0, 2) === 'on') {
                                            var onEvent = dataJson[key][k];
                                            item[k] = function (onEvent) {
                                                return function (event) {
                                                    eval(onEvent);
                                                };
                                            }(onEvent);
                                        } else {
                                            item[k] = dataJson[key][k];
                                        }
                                    }
                                }
                                if (key.indexOf('header') === 0) item.className += ' menuHeader';
                                if (key.indexOf('item') === 0) item.className += ' menuLink';
                                if (key.indexOf('seperator') === 0 || key.indexOf('separator') === 0) item.className += ' seperator separator';
                                this.ctx.appendChild(item);
                            }
                        }
                        x = e.clientX > 0 ? e.clientX : e.pageX;
                        y = e.clientY > 0 ? e.clientY : e.pageY;
                        e.view.position = e.view.frameElement ? e.view.frameElement.getBoundingClientRect() : e.target.offsetParent.getBoundingClientRect();
                        if (e.view.frameElement) {
                            x += e.view.position.left;
                            y += e.view.frameElement.offsetParent.offsetTop;
                        } else {
                            if (e.target.parentNode.parentNode.classList.contains('node')) {
                                x += 50;
                            }
                        }
                        if (x > e.view.position.width) {
                            x = e.view.position.width - this.ctx.offsetWidth;
                        }
                        if (y + this.ctx.offsetHeight / 2 > e.view.position.height) {
                            y = e.view.position.height - this.ctx.offsetHeight - 5;
                        } else if (y - this.ctx.offsetHeight / 2 < e.view.position.top) {
                            y = e.view.position.top + 5;
                        } else {
                            y = y - this.ctx.offsetHeight / 2;
                        }
                        this.itemToChange = id;
                        this.selectedObjectName = title;
                        this.dopopup(this.ctx, x + 10, y);
                    } else {
                        el = el.firstChild;
                        var ctx = d.getElementById('mx_contextmenu');
                        e.target.dataset.toggle = '#mx_contextmenu';
                        evo.hideDropDown(e);
                        this.setSelectedByContext(id);
                        var i4 = d.getElementById('item4'),
                            i5 = d.getElementById('item5'),
                            i8 = d.getElementById('item8'),
                            i9 = d.getElementById('item9'),
                            i10 = d.getElementById('item10'),
                            i11 = d.getElementById('item11');
                        if (evo.permission.publish_document === 1) {
                            i9.style.display = 'block';
                            i10.style.display = 'block';
                            if (parseInt(el.dataset.published) === 1) {
                                i9.style.display = 'none';
                            } else {
                                i10.style.display = 'none';
                            }
                        } else if (i5) {
                            i5.style.display = 'none';
                        }
                        if (evo.permission.delete_document === 1) {
                            i4.style.display = 'block';
                            i8.style.display = 'block';
                            if (parseInt(el.dataset.deleted) === 1) {
                                i4.style.display = 'none';
                                i9.style.display = 'none';
                                i10.style.display = 'none';
                            } else {
                                i8.style.display = 'none';
                            }
                        }
                        if (i11) {
                            if (parseInt(el.dataset.isfolder) === 1) {
                                i11.style.display = 'block';
                            } else {
                                i11.style.display = 'none';
                            }
                        }
                        var bodyHeight = tree.offsetHeight + tree.offsetTop;
                        x = e.clientX > 0 ? e.clientX : e.pageX;
                        y = e.clientY > 0 ? e.clientY : e.pageY;
                        if (y + ctx.offsetHeight / 2 > bodyHeight) {
                            y = bodyHeight - ctx.offsetHeight - 5;
                        } else if (y - ctx.offsetHeight / 2 < tree.offsetTop) {
                            y = tree.offsetTop + 5;
                        } else {
                            y = y - ctx.offsetHeight / 2;
                        }
                        if (e.target.parentNode.parentNode.classList.contains('node')) x += 50;
                        this.itemToChange = id;
                        this.selectedObjectName = title;
                        if (ctx.classList.contains('show')) {
                            ctx.classList.remove('show');
                            setTimeout(function () {
                                evo.tree.dopopup(ctx, x + 10, y);
                            }, 100);
                        } else {
                            this.dopopup(ctx, x + 10, y);
                        }
                    }
                    e.stopPropagation();
                }
            },
            dopopup: function (el, a, b) {
                if (this.selectedObjectName.length > 30) {
                    this.selectedObjectName = this.selectedObjectName.substr(0, 30) + '...';
                }
                var f = d.getElementById('nameHolder');
                f.textContent = this.selectedObjectName;
                el.style.left = a + (evo.config.textdir === 'rtl' ? '-190' : '') + 'px';
                el.style.top = b + 'px';
                el.classList.add('show');
            },
            menuHandler: function (a) {
                switch (a) {
                    case 1:
                        this.setActiveFromContextMenu(this.itemToChange);
                        evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=3&id=' + this.itemToChange, title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                        break;
                    case 2:
                        this.setActiveFromContextMenu(this.itemToChange);
                        evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=27&r=1&id=' + this.itemToChange, title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                        break;
                    case 3:
                        evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=4&pid=' + this.itemToChange, title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                        break;
                    case 4:
                        if (this.selectedObjectDeleted) {
                            alert('"' + this.selectedObjectName + '" ' + evo.lang.already_deleted);
                        } else if (confirm('"' + this.selectedObjectName + '"\n\n' + evo.lang.confirm_delete_resource) === true) {
                            evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=6&id=' + this.itemToChange + '&_token=' + encodeURIComponent(evo.tabsCsrfToken()), title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                        }
                        break;
                    case 5:
                        this.setActiveFromContextMenu(this.itemToChange);
                        evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=51&id=' + this.itemToChange, title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                        break;
                    case 6:
                        evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=72&pid=' + this.itemToChange, title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                        break;
                    case 7:
                        if (confirm(evo.lang.confirm_resource_duplicate) === true) {
                            evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=94&id=' + this.itemToChange + '&_token=' + encodeURIComponent(evo.tabsCsrfToken()), title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                        }
                        break;
                    case 8:
                        if (d.getElementById('node' + this.itemToChange).firstChild.dataset.deleted) {
                            if (confirm('"' + this.selectedObjectName + '" ' + evo.lang.confirm_undelete) === true) {
                                evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=63&id=' + this.itemToChange + '&_token=' + encodeURIComponent(evo.tabsCsrfToken()), title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                            }
                        } else {
                            alert('"' + this.selectedObjectName + '"' + evo.lang.not_deleted);
                        }
                        break;
                    case 9:
                        if (confirm('"' + this.selectedObjectName + '" ' + evo.lang.confirm_publish) === true) {
                            evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=61&id=' + this.itemToChange + '&_token=' + encodeURIComponent(evo.tabsCsrfToken()), title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                        }
                        break;
                    case 10:
                        if (this.itemToChange !== evo.config.site_start) {
                            if (confirm('"' + this.selectedObjectName + '" ' + evo.lang.confirm_unpublish) === true) {
                                evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=62&id=' + this.itemToChange + '&_token=' + encodeURIComponent(evo.tabsCsrfToken()), title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                            }
                        } else {
                            evo.alert('Document is linked to site_start variable and cannot be unpublished!');
                        }
                        break;
                    case 11:
                        evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=56&id=' + this.itemToChange, title: evo.escapeHtml(this.selectedObjectName) + '<small>(' + this.itemToChange + ')</small>' });
                        break;
                    case 12:
                        w.open(d.getElementById('node' + this.itemToChange).firstChild.dataset.href, 'previeWin');
                        break;
                    default:
                        evo.alert('Unknown operation command.');
                }
            },
            setSelected: function (a) {
                var el = d.querySelector('#tree .current');
                if (el) el.classList.remove('current');
                if (a) {
                    if (typeof a === 'object') {
                        a.classList.add('current');
                    } else {
                        el = d.querySelector('#node' + a + '>.node') || d.getElementById('node' + a);
                        if (el) el.classList.add('current');
                    }
                }
            },
            setActiveFromContextMenu: function (a) {
                var el = d.querySelector('#node' + a + '>.node');
                if (el) this.setSelected(el);
            },
            setSelectedByContext: function (a) {
                var el = d.querySelector('.treeRoot .selected');
                if (el) el.classList.remove('selected');
                el = d.querySelector('#node' + a + '>.node');
                if (el) el.classList.add('selected');
            },
            getSortMenuIndexTarget: function () {
                var node = d.querySelector('#tree .current')
                    || d.querySelector('.treeRoot .selected')
                    || d.querySelector('.treeRoot .node')
                    || d.querySelector('#node0 > .node');
                var trigger = d.getElementById('treeMenu_sortingindex');
                var fallbackTitle = trigger ? trigger.getAttribute('title') : 'Sort menu index';

                if (!node) {
                    return { id: 0, title: fallbackTitle };
                }

                var id = node.dataset.id || node.parentNode.id.replace('node', '');
                var title = node.dataset.titleEsc
                    || (node.querySelector('.title') ? node.querySelector('.title').textContent : '')
                    || fallbackTitle;

                return { id: id, title: title };
            },
            openSortMenuIndex: function () {
                var target = this.getSortMenuIndexTarget();
                this.itemToChange = target.id;
                this.selectedObjectName = target.title;
                this.setSelected(target.id);
                evo.tabs({ url: evo.EVO_MANAGER_URL + '?a=56&id=' + target.id, title: evo.escapeHtml(target.title) + '<small>(' + target.id + ')</small>' });
            },
            setItemToChange: function () {
                var a = w.main.document && (w.main.document.URL || evo.normalizeUrl(w.main.document.location.href)),
                    b = evo.getActionFromUrl(a);
                if (a && evo.typesactions[b]) {
                    this.itemToChange = (evo.typesactions[b] === 7 ? '' : evo.typesactions[b] + '_') + parseInt(evo.main.getQueryVariable('id', a));
                } else {
                    this.itemToChange = '';
                }
                this.setSelected(this.itemToChange);
            },
            // withFolderState: the reload also stores the folders opened here, in the same request (a separate
            // saveFolderState() request can finish after it and leave the session with the old state)
            restoreTree: function (withFolderState) {
                //console.log('evo.tree.restoreTree()');
                let _this = this;
                let folderState = withFolderState === true ? this.getFolderState() : '';
                d.getElementById('treeloader').classList.add('visible');
                d.querySelectorAll('.treeRoot').forEach(function (element) {
                    _this.setItemToChange();
                    let rpcNode = d.getElementById(element.id);
                    let parent = element.id.replace('treeRoot', '');
                    evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', 'a=1&f=nodes&indent=1&parent=' + parent + '&expandAll=2&id=' + _this.itemToChange + folderState, function (r) {
                        evo.tree.rpcLoadData(r, rpcNode);
                        evo.tree.draggable();
                    });
                });
            },
            expandTree: function () {
                d.getElementById('treeloader').classList.add('visible');
                let _this = this;
                d.querySelectorAll('.treeRoot').forEach(function (element) {
                    let rpcNode = d.getElementById(element.id);
                    let parent = element.id.replace('treeRoot', '');
                    evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', 'a=1&f=nodes&indent=1&parent=' + parent + '&expandAll=1&id=' + _this.itemToChange, function (r) {
                        evo.tree.rpcLoadData(r, rpcNode);
                        evo.tree.saveFolderState();
                        evo.tree.draggable();
                    });
                });
            },
            collapseTree: function () {
                d.getElementById('treeloader').classList.add('visible');
                let _this = this;
                d.querySelectorAll('.treeRoot').forEach(function (element) {
                    let rpcNode = d.getElementById(element.id);
                    let parent = element.id.replace('treeRoot', '');
                    evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', 'a=1&f=nodes&indent=1&parent=' + parent + '&expandAll=0&id=' + _this.itemToChange, function (r) {
                        evo.openedArray = [];
                        evo.tree.saveFolderState();
                        evo.tree.rpcLoadData(r, rpcNode);
                        evo.tree.draggable();
                    });
                });
            },
            updateTree: function () {
                let a = d.sortFrm;
                d.getElementById('treeloader').classList.add('visible');
                let _this = this;
                d.querySelectorAll('.treeRoot').forEach(function (element) {
                    let rpcNode = d.getElementById(element.id);
                    let parent = element.id.replace('treeRoot', '');
                    let b = 'a=1&f=nodes&indent=1&parent=' + parent + '&expandAll=2&dt=' + a.dt.value + '&tree_sortby=' + a.sortby.value + '&tree_sortdir=' + a.sortdir.value + '&tree_nodename=' + a.nodename.value + '&id=' + _this.itemToChange + '&showonlyfolders=' + a.showonlyfolders.value;
                    evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', b, function (r) {
                        evo.tree.rpcLoadData(r, rpcNode);
                        evo.tree.draggable();
                    });
                });
            },
            getFolderState: function () {
                var a;
                if (evo.openedArray !== [0]) {
                    a = '&opened=';
                    for (var key in evo.openedArray) {
                        if (evo.openedArray[key]) {
                            a += key + '|';
                        }
                    }
                } else {
                    a = '&opened=';
                }
                return a;
            },
            saveFolderState: function () {
                evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', 'a=1&f=nodes&savestateonly=1' + this.getFolderState());
            },
            showSorter: function (e) {
                e = e || w.event;
                var el = d.getElementById('floater');
                e.target.dataset.toggle = '#floater';
                el.classList.toggle('show');
                el.onclick = function (e) {
                    e.stopPropagation();
                };
            },
            emptyTrash: function () {
                if (confirm(evo.lang.confirm_empty_trash) === true) {
                    evo.get(evo.EVO_MANAGER_URL + '?a=64', function () {
                        evo.tabsClose(evo.tree.deleted);
                        evo.tree.deleted = [];
                        evo.tree.restoreTree();
                    });
                }
            },
            showBin: function (a) {
                var el = d.getElementById('treeMenu_emptytrash');
                if (el) {
                    if (a) {
                        el.title = evo.lang.empty_recycle_bin;
                        el.classList.remove('disabled');
                        el.setAttribute('aria-disabled', 'false');
                        el.dataset.binState = 'full';
                        el.innerHTML = evo.style.icon_trash;
                        el.onclick = function () {
                            evo.tree.emptyTrash();
                        };
                        var els = d.getElementById('tree').querySelectorAll('.deleted');
                        for (var i = 0; i < els.length; i++) {
                            this.deleted[els[i].dataset.id] = 'evo-tab-page-' + evo.urlToUid('a=27&id=' + els[i].dataset.id);
                        }
                    } else {
                        el.title = evo.lang.empty_recycle_bin_empty;
                        el.classList.add('disabled');
                        el.setAttribute('aria-disabled', 'true');
                        el.dataset.binState = 'empty';
                        el.innerHTML = evo.style.icon_trash_alt;
                        el.onclick = null;
                    }
                }
            },
            unlockElement: function (a, b, c) {
                var m = evo.lockedElementsTranslation.msg.replace('[+id+]', b).replace('[+element_type+]', evo.lockedElementsTranslation['type' + a]);
                if (confirm(m) === true) {
                    evo.get(evo.EVO_MANAGER_URL + '?a=67&type=' + encodeURIComponent(a) + '&id=' + encodeURIComponent(b), function (r) {
                        if (parseInt(r) === 1) {
                            c.parentNode.removeChild(c);
                        } else {
                            alert(r);
                        }
                    });
                }
            },
            resizeTree: function () { }
        },
        removeLocks: function () {
            if (confirm(evo.lang.confirm_remove_locks.replace(/\\n/g, '\n')) === true) {
                //w.main.location.href = evo.EVO_MANAGER_URL + '?a=67'
                evo.get(evo.EVO_MANAGER_URL + '?a=67', function () {
                    evo.tree.restoreTree();
                });
            }
        },
        keepMeAlive: function () {
            evo.get('includes/session_keepalive.php?tok=' + d.getElementById('sessTokenInput').value + '&o=' + Math.random(), function (r) {
                r = JSON.parse(r);
                if (r.status !== 'ok') w.location.href = evo.EVO_MANAGER_URL + '?a=8&_token=' + encodeURIComponent(evo.tabsCsrfToken());
            });
        },
        openWindow: function (a) {
            if (typeof a !== 'object') {
                a = {
                    'url': a
                };
            }
            if (!a.width) a.width = parseInt(w.innerWidth * 0.9) + 'px';
            if (!a.height) a.height = parseInt(w.innerHeight * 0.8) + 'px';
            if (!a.left) a.left = parseInt(w.innerWidth * 0.05) + 'px';
            if (!a.top) a.top = parseInt(w.innerHeight * 0.1) + 'px';
            if (!a.title) a.title = Math.floor((Math.random() * 999999) + 1);
            if (a.url) {
                if (this.plugins.EVOmodal === 1) {
                    top.EVO.modal.show(a);
                } else {
                    w.open(a.url, a.title, 'width=' + a.width + ',height=' + a.height + ',top=' + a.top + ',left=' + a.left + ',toolbar=no,location=no,directories=no,status=no,menubar=no,scrollbars=yes,resizable=no');
                }
            }
        },
        tabsClose: function (a) {
            if (evo.config.global_tabs && a) {
                for (var k in a) {
                    if (a.hasOwnProperty(k)) {
                        var el = d.getElementById(a[k]);
                        if (el) {
                            el.firstElementChild.contentWindow.documentDirty = false;
                            el.close();
                        }
                    }
                }
            }
        },
        tabs: function (a) {
            var navigationLink = typeof a.currentTarget !== 'undefined' && !a.defaultPrevented ? modxMainTargetLinkHelper.getMainTargetLink(a) : null;
            // This also receives every document click: only navigation closes
            // the narrow drawer, never its own toggle or a menu/filter control.
            if (!a.restoring && (a.url || navigationLink)) evo.resizer.closeDrawer();
            function Tabs(a) {
                var s = this;
                this.url = a.url.replace(new RegExp(evo.EVO_MANAGER_URL, 'g'), '');
                this.title = evo.tabTitle(a.title || '');
                this.name = a.name || '';
                this.timer = null;
                this.olduid = '';
                this.closeactions = [6, 61, 62, 63, 94];
                this.saveAndCloseActions = [75, 86, 99, 106];
                this.reload = typeof a.reload !== 'undefined' ? a.reload : 1;
                this.restoring = !!a.restoring;
                this.activate = !!a.activate;
                this.action = evo.getActionFromUrl(a.url);
                this.getTab = evo.main.getQueryVariable('tab', a.url);
                this.uid = evo.getActionFromUrl(a.url, 2) ? 'home' : evo.urlToUid(a.url);
                this.page = d.getElementById('evo-tab-page-' + this.uid);
                this.row = d.getElementsByClassName('evo-tab-row')[0].firstElementChild;
                this.tab = d.getElementById('evo-tab-' + this.uid);
                if (this.page) {
                    if (this.uid === 'home') {
                        if (this.reload) {
                            this.page.firstElementChild.src = this.url;
                            this.show();
                        } else {
                            this.reload = 1;
                            if (this.tab.onclick === null) {
                                this.tab.onclick = function (e) {
                                    return s.select.call(s, e, this);
                                };
                                this.tab.ondblclick = function (e) {
                                    if (e && e.preventDefault) {
                                        e.preventDefault();
                                    }
                                    if (e && e.stopPropagation) {
                                        e.stopPropagation();
                                    }
                                    s.reloadFrame();
                                    return false;
                                };
                            }
                            this.tab.show = function (e) {
                                s.show.call(s, e);
                            };
                            this.show();
                        }
                    } else {
                        var frame = this.page.firstElementChild,
                            currentUrl = frame ? evo.normalizeUrl(frame.getAttribute('src') || '') : '',
                            requestedUrl = evo.normalizeUrl(this.url);
                        if (this.reload && frame && currentUrl && currentUrl !== requestedUrl) {
                            frame.src = this.url;
                            this.show();
                        } else {
                            this.show();
                        }
                        if (~this.closeactions.indexOf(this.action)) {
                            this.setDocPublished();
                            // a close action changes data: it runs on the token of its URL, which the manager's own
                            // links carry and an address from another site does not
                            evo.get(this.url, function (r) {
                                /__alertQuit\(\)/.test(r) && evo.alert(r.match(/\<body\>(.*?)\<\/body\>/s)[0]);
                                evo.tree.restoreTree();
                            }, undefined, true);
                        }
                    }
                } else if (~this.closeactions.indexOf(this.action)) {
                    evo.get(this.url, function (r) {
                        /__alertQuit\(\)/.test(r) && evo.alert(r.match(/\<body\>(.*?)\<\/body\>/s)[0]);
                        evo.tree.restoreTree();
                    }, undefined, true);
                } else {
                    this.create();
                }
            }

            Tabs.prototype = {
                create: function () {
                    var s = this;
                    evo.main.work();
                    evo.tabs.selected = this.row.querySelector('.selected');
                    var keepSelected = this.restoring && !this.activate && evo.tabs.selected;
                    if (!keepSelected && evo.tabs.selected) {
                        d.getElementById(evo.tabs.selected.id.replace('tab', 'tab-page')).classList.remove('show');
                        evo.tabs.selected.classList.remove('selected');
                    }
                    this.page = d.createElement('div');
                    this.page.id = 'evo-tab-page-' + this.uid;
                    this.page.className = 'evo-tab-page iframe-scroller' + (keepSelected ? '' : ' show');
                    if (/iPhone|iPad|iPod/i.test(navigator.userAgent)) {
                        this.page.innerHTML = '<iframe class="tabframes" src="' + this.url + '" name="' + this.name + '" width="100%" height="100%" scrolling="no" frameborder="0"></iframe>';
                    } else {
                        this.page.innerHTML = '<iframe class="tabframes" src="' + this.url + '" name="' + this.name + '" width="100%" height="100%" scrolling="auto" frameborder="0"></iframe>';
                    }
                    d.getElementById('main').appendChild(this.page);
                    //console.time('load-tab');
                    this.page.firstElementChild.onload = function (e) {
                        if (!s.tab) return;
                        s.onload.call(s, e);
                        //console.timeEnd('load-tab');
                    };
                    this.tab = d.createElement('h2');
                    this.tab.id = 'evo-tab-' + this.uid;
                    this.tab.className = 'tab' + (keepSelected ? '' : ' selected');
                    this.icon = '';
                    if (!/<(?:i|svg)\b/i.test(this.title)) {
                        var typeIcon = evo.setTypeIcon(this.action);
                        this.icon = /</.test(typeIcon) ? typeIcon : '<i class="' + typeIcon + '"></i>';
                    }
                    this.txt = evo.title(this.title);
                    this.tab.innerHTML = '<span class="tab-title">' + this.icon + this.title + '</span><span class="tab-close">×</span>';
                    this.cleanTitle();
                    this.tab.dataset.url = this.url;
                    this.tab.dataset.title = this.title;
                    this.row.appendChild(this.tab);
                    this.tab.onclick = function (e) {
                        return s.select.call(s, e, this);
                    };
                    this.tab.ondblclick = function (e) {
                        if (e && e.preventDefault) {
                            e.preventDefault();
                        }
                        if (e && e.stopPropagation) {
                            e.stopPropagation();
                        }
                        if (e && e.target && e.target.classList && e.target.classList.contains('tab-close')) {
                            return false;
                        }
                        s.reloadFrame();
                        return false;
                    };
                    this.tab.close = function (e) {
                        s.close.call(s, e);
                    };
                    this.tab.show = function (e) {
                        s.show.call(s, e);
                    };
                    this.page.close = function (e) {
                        s.close.call(s, e);
                    };
                    evo.tabsStore();
                },
                onload: function (e) {
                    var s = this;
                    var prevMain = w.main;
                    w.main = e.target.contentWindow || e.target.defaultView;
                    var tabWindow = w.main;
                    this.url = evo.normalizeUrl(w.main.location.href) || evo.normalizeUrl(w.location.href);
                    this.olduid = this.uid;
                    this.uid = evo.urlToUid(this.url);
                    if (!!w.main.__alertQuit) {
                        w.main.alert = function (a) { };
                        var message = w.main.document.body.innerHTML;
                        w.main.document.body.style.display = 'none';
                        history.pushState(evo.tabsHistoryState(this.url), d.title, evo.tabsHistoryUrl(this.url));
                        w.onpopstate = function () {
                            history.go(1);
                        };
                        evo.alert(message);
                        var alertAction = evo.getActionFromUrl(this.url),
                            alertId = evo.main.getQueryVariable('id', this.url);
                        // only an element page has a lock to look up; any other page that alerts (System Settings
                        // held by another manager, no privileges) has nothing left to show, so its tab goes
                        if (!evo.typesactions[alertAction] || !alertId) {
                            s.page.close();
                        } else {
                            evo.getLockedElements(alertAction, alertId, function (data) {
                                if (!!data || ~s.closeactions.indexOf(evo.getActionFromUrl(s.url))) {
                                    s.page.close();
                                    evo.tree.restoreTree();
                                } else {
                                    w.main.location.href = evo.EVO_MANAGER_URL + s.url;
                                    w.history.replaceState(evo.tabsHistoryState(s.url), d.title, evo.tabsHistoryUrl(s.url));
                                }
                            });
                        }
                    } else {
                        if (evo.getActionFromUrl(this.url, 2) || (~this.saveAndCloseActions.indexOf(evo.getActionFromUrl(this.url)) && parseInt(evo.main.getQueryVariable('r', this.url)))) {
                            this.close(e);
                        } else if (this.olduid !== this.uid && d.getElementById('evo-tab-' + this.uid)) {
                            this.close(e);
                            d.getElementById('evo-tab-' + this.uid).show();
                            if (parseInt(evo.main.getQueryVariable('r', this.url)) === 2) {
                                w.main.location.href = this.url;
                            }
                        } else {
                            this.title = w.main.document.body.querySelectorAll('h1')[0] && evo.tabTitle(w.main.document.body.querySelectorAll('h1')[0].innerHTML) || this.title;
                            // Native pages can use the manager tab as their only heading.
                            // Keep the action icon selected when that tab was created.
                            if (this.icon && !/<(?:i|svg)\b/i.test(this.title)) {
                                this.title = this.icon + this.title;
                            }
                            this.txt = evo.title(this.title);
                            if (this.title && this.uid !== 'home') {
                                this.tab.innerHTML = '<span class="tab-title">' + this.title + '</span><span class="tab-close">×</span>';
                                this.cleanTitle();
                            }
                            this.page.id = 'evo-tab-page-' + this.uid;
                            this.tab.id = 'evo-tab-' + this.uid;
                            if (this.olduid === 'home' && this.uid !== 'home') {
                                this.tab.style.display = '';
                                this.tab.removeAttribute('data-target');
                            }
                            this.tab.dataset.url = this.url;
                            this.tab.dataset.title = this.title;
                            this.tab.classList.remove('changed');
                            var allowShow = !(this.restoring && !this.activate && (!this.tab || !this.tab.classList.contains('selected')));
                            if (allowShow) {
                                this.show();
                                evo.main.onload(e);
                                evo.moduleViewport.scheduleSync();
                            } else if (prevMain) {
                                w.main = prevMain;
                            }
                            this.watchChanges(tabWindow);
                            // a save that keeps the editor open (no reload) clears the mark here
                            tabWindow.document.addEventListener('evo:saved', function () {
                                if (!tabWindow.documentDirty) {
                                    s.tab.classList.remove('changed');
                                    s.watchChanges(tabWindow);
                                }
                            }, false);
                        }
                    }
                },
                watchChanges: function (tabWindow) {
                    var s = this;
                    var doc = tabWindow.document;
                    var events = ['click', 'keyup'];
                    var mark = function () {
                        if (!tabWindow.documentDirty) {
                            return;
                        }
                        s.tab.classList.add('changed');
                        events.forEach(function (type) {
                            doc.removeEventListener(type, mark, false);
                        });
                    };
                    if (this.markChanged && this.markChangedDoc === doc) {
                        events.forEach(function (type) {
                            doc.removeEventListener(type, s.markChanged, false);
                        });
                    }
                    this.markChanged = mark;
                    this.markChangedDoc = doc;
                    events.forEach(function (type) {
                        doc.addEventListener(type, mark, false);
                    });
                },
                cleanTitle: function () {
                    var titleEl = this.tab && this.tab.querySelector ? this.tab.querySelector('.tab-title') : null;
                    if (!titleEl) {
                        return;
                    }
                    titleEl.removeAttribute('title');
                    titleEl.removeAttribute('data-tooltip');
                    var removable = titleEl.querySelectorAll('.help, svg title');
                    for (var i = removable.length - 1; i >= 0; i--) {
                        removable[i].parentNode.removeChild(removable[i]);
                    }
                    var titled = titleEl.querySelectorAll('[title], [data-tooltip]');
                    for (var j = 0; j < titled.length; j++) {
                        titled[j].removeAttribute('title');
                        titled[j].removeAttribute('data-tooltip');
                    }
                    var svgs = titleEl.querySelectorAll('svg');
                    for (var k = 0; k < svgs.length; k++) {
                        svgs[k].setAttribute('aria-hidden', 'true');
                        svgs[k].setAttribute('focusable', 'false');
                    }
                },
                show: function () {
                    if (!this.restoring) evo.resizer.closeDrawer();
                    evo.tabs.selected = this.row.querySelector('.selected');
                    if (evo.tabs.selected && evo.tabs.selected !== this.tab) {
                        d.getElementById(evo.tabs.selected.id.replace('tab', 'tab-page')).classList.remove('show');
                        evo.tabs.selected.classList.remove('selected');
                    }
                    this.page.classList.add('show');
                    this.tab.classList.add('selected');
                    evo.title(this.txt);
                    evo.tabs.selected = this.tab;
                    w.main = this.page.firstElementChild.contentWindow;
                    evo.moduleViewport.syncFrame(this.page.firstElementChild);
                    if (this.getTab && this.action === 76 && !~w.main.frameElement.contentDocument.location.href.indexOf(this.url)) {
                        w.main.frameElement.src = this.url;
                    } else {
                        w.history.replaceState(evo.tabsHistoryState(this.url), w.main.document.title, evo.tabsHistoryUrl(this.url));
                        evo.tree.setItemToChange();
                        evo.main.tabRow.scroll(this.row, this.tab, 350);
                    }
                    evo.tabsStore();
                    evo.moduleViewport.scheduleSync();
                },
                close: function (e) {
                    var documentDirty = this.page.firstElementChild.contentWindow.documentDirty;
                    var checkDirt = !!this.page.firstElementChild.contentWindow.checkDirt;
                    if (documentDirty && checkDirt && confirm(this.page.firstElementChild.contentWindow.checkDirt(e)) || !documentDirty) {
                        if (evo.tabs.selected === this.tab) {
                            tree.ca = 'open';
                        }
                        evo.tabs.selected = this.tab.classList.contains('selected') ? this.tab.previousElementSibling : this.row.querySelector('.selected');
                        this.page.parentNode.removeChild(this.page);
                        this.row.removeChild(this.tab);
                        if (evo.tabs.selected) {
                            if (typeof evo.tabs.selected.show === 'function') {
                                evo.tabs.selected.show();
                            } else {
                                var url = (evo.tabs.selected.dataset && evo.tabs.selected.dataset.url) ? evo.tabs.selected.dataset.url : '';
                                if (!url && evo.tabs.selected.dataset && evo.tabs.selected.dataset.target) {
                                    var page = d.getElementById(evo.tabs.selected.dataset.target);
                                    if (page && page.firstElementChild) {
                                        url = page.firstElementChild.getAttribute('src') || '';
                                    }
                                }
                                if (!url && evo.tabs.selected.id) {
                                    var pageId = evo.tabs.selected.id.replace('evo-tab-', 'evo-tab-page-');
                                    var pageEl = d.getElementById(pageId);
                                    if (pageEl && pageEl.firstElementChild) {
                                        url = pageEl.firstElementChild.getAttribute('src') || '';
                                    }
                                }
                                if (url) {
                                    var title = (evo.tabs.selected.dataset && evo.tabs.selected.dataset.title) ? evo.tabs.selected.dataset.title : '';
                                    if (!title) {
                                        var titleEl = evo.tabs.selected.querySelector('.tab-title');
                                        title = titleEl ? titleEl.innerHTML : 'blank';
                                    }
                                    evo.tabs({ url: url, title: title, reload: 0 });
                                }
                            }
                        } else {
                            evo.tabs({ url: '?a=2', title: 'Dashboard', reload: 0 });
                        }
                    }
                    evo.tabsStore();
                    evo.moduleViewport.scheduleSync();
                    evo.main.stopWork();
                },
                select: function (e) {
                    if (e && e.preventDefault) {
                        e.preventDefault();
                    }
                    if (e && e.stopPropagation) {
                        e.stopPropagation();
                    }
                    var isClose = e && e.target && e.target.classList && e.target.classList.contains('tab-close');
                    if (!isClose) evo.resizer.closeDrawer();
                    if (isClose) {
                        this.close(e);
                    } else if (evo.tabs.selected === this.tab) {
                        var s = this;
                        if (this.timer) {
                            clearTimeout(this.timer);
                            this.timer = null;
                            this.reloadFrame();
                        } else {
                            this.timer = setTimeout(function () {
                                s.timer = null;
                            }, 250);
                        }
                    } else {
                        this.show();
                    }
                    return false;
                },
                setDocPublished: function () {
                    var el = w.main.document.getElementsByName('publishedcheck')[0];
                    if (el) {
                        el.checked = this.action === 61;
                        w.main.document.getElementsByName('published')[0].value = +el.checked;
                    }
                    if (evo.getActionFromUrl(evo.normalizeUrl(w.main.location.href), 3)) {
                        this.reloadFrame();
                    }
                },
                reloadFrame: function () {
                    var frame = this.page && this.page.firstElementChild;
                    if (!frame) {
                        return;
                    }
                    var url = '';
                    try {
                        url = frame.contentWindow && frame.contentWindow.location ? frame.contentWindow.location.href : '';
                    } catch (ignore) {
                        url = '';
                    }
                    url = url || frame.getAttribute('src') || this.url;
                    try {
                        frame.contentWindow.location.replace(url);
                    } catch (ignore) {
                        frame.src = url;
                    }
                }
            };
            if (evo.config.global_tabs) {
                if (typeof a.currentTarget !== 'undefined') {
                    var e = a;
                    var link = navigationLink;
                    if (link) {
                        a = link;
                        if (e.shiftKey) {
                            evo.openWindow({ url: a.href });
                        } else {
                            evo.tabs({ url: a.href, title: a.innerHTML });
                        }
                        e.preventDefault();
                    }
                } else {
                    return new Tabs(a);
                }
            } else if (a.url) {
                if (w.main) {
                    w.main.frameElement.src = a.url;
                } else {
                    evo.openWindow(a.url);
                }
            }
        },
        popup: function (a) {
            if (typeof a === 'object' && (a.url || a.content || a.text)) {
                var o = {
                    addclass: '',
                    animation: 'fade', // fade
                    content: a.content || a.text || '',
                    clickclose: 0,
                    closeall: 0,
                    data: '', // for ajax send data
                    dataType: 'document', // for ajax
                    delay: 5000,
                    draggable: !1, // false | true
                    event: null,
                    height: 'auto', // auto | 100 | 100rem | 100px | 100%
                    hide: 1, // close after delay
                    hover: 1, // close after hover
                    icon: '', // empty | evo-icon class | none
                    iframe: 'iframe', // iframe | ajax
                    margin: '.5rem',
                    maxheight: '',
                    method: 'GET', // POST | GET
                    overlay: 0, // add overlay
                    overlayclose: 0, // click overlay to close
                    position: 'center', // center | left top | left bottom | right top | right bottom
                    resize: !1, // false | true
                    selector: '', // dataType: document, selector: 'body'
                    showclose: 1, // show close button
                    target: 'main', // ! not used
                    uid: '',
                    type: 'default', // default | info | danger | success | dark | warning
                    title: '',
                    url: '',
                    width: '20rem',
                    wrap: a.wrap || w.main.document.body, // parentNode
                    zIndex: 10500,
                    w: null,
                    show: function () {
                        if (~o.position.indexOf('center')) {
                            if (o.event) {
                                o.el.style.left = o.event.clientX + o.mt + 'px';
                                o.el.style.bottom = o.w.innerHeight - o.el.offsetHeight - o.event.clientY + o.mt + 'px';
                            } else {
                                o.el.style.left = /(%)/.test(o.width) ? (100 - parseInt(o.width)) / 2 - o.mt / (o.w.innerWidth / 100) + '%' : (o.w.innerWidth - o.el.offsetWidth) / 2 - o.mt + 'px';
                                o.el.style.bottom = /(%)/.test(o.height) ? (100 - parseInt(o.height)) / 2 - o.mt / (o.w.innerHeight / 100) + '%' : (o.w.innerHeight - o.el.offsetHeight - o.wrap.offsetTop) / 2 - o.mt + 'px';
                            }
                        }
                        if (~o.position.indexOf('left')) {
                            o.el.style.left = 0;
                        }
                        if (~o.position.indexOf('right')) {
                            o.el.style.right = 0;
                        } else {
                            o.el.style.right = 'auto';
                        }
                        if (~o.position.indexOf('top')) {
                            o.el.style.top = 0;
                            o.el.style.bottom = '';
                        } else {
                            o.el.style.top = 'auto';
                        }
                        if (~o.position.indexOf('bottom')) {
                            o.el.style.bottom = 0;
                        }
                        o.calc();
                        o.el.className += ' in';
                        if (o.showclose) {
                            o.el.querySelector('.close').onclick = o.close;
                        }
                        if (o.hide) {
                            o.el.timer = setTimeout(function () {
                                clearTimeout(o.el.timer);
                                o.close();
                            }, o.delay);
                        }
                        if (o.hover) {
                            o.el.onmouseenter = function () {
                                clearTimeout(o.el.timer);
                            };
                            o.el.onmouseleave = o.close;
                        }
                        if (o.overlayclose && o.o) {
                            o.o.onclick = o.close;
                        }
                        if (o.clickclose) {
                            o.el.onclick = o.close;
                        }
                        if (o.draggable) {
                            evo.dragging(o.el, { wrap: o.wrap, resize: o.resize });
                        }
                        o.el.classList.add('show');
                    },
                    close: function (e) {
                        o.event = e || o.event || w.event;
                        if (o.url && o.iframe === 'iframe') {
                            var els = o.wrap.ownerDocument.querySelectorAll('.' + o.className + '.in');
                            if (els) {
                                var documentDirty = o.el.lastElementChild.firstElementChild.contentWindow.documentDirty;
                                if (documentDirty && confirm(o.el.lastElementChild.firstElementChild.contentWindow.checkDirt(o.event)) || !documentDirty) {
                                    o.el.classList.remove('in');
                                    if (!o.animation) {
                                        o.el.classList.remove('show');
                                    }
                                    o.calc(1);
                                    if (o.o && o.o.parentNode) {
                                        o.o.parentNode.removeChild(o.o);
                                        o.wrap.style.overflow = '';
                                    }
                                    o.el.timer = setTimeout(function () {
                                        clearTimeout(o.el.timer);
                                        if (o.el.parentNode) {
                                            o.el.parentNode.removeChild(o.el);
                                        }
                                    }, 200);
                                }
                            }
                        } else {
                            o.el.classList.remove('in');
                            if (!o.animation) {
                                o.el.classList.remove('show');
                            }
                            o.calc(1);
                            if (o.o && o.o.parentNode) {
                                o.o.parentNode.removeChild(o.o);
                                o.wrap.style.overflow = '';
                            }
                            o.el.timer = setTimeout(function () {
                                clearTimeout(o.el.timer);
                                if (o.el.parentNode) {
                                    o.el.parentNode.removeChild(o.el);
                                }
                            }, 200);
                        }
                        if (typeof o.onclose === 'function') {
                            o.onclose(e, o.el);
                        }
                    },
                    calc: function (f) {
                        var els = o.wrap.ownerDocument.querySelectorAll('.' + o.className + '.in[data-position="' + o.el.dataset.position + '"]');
                        if (els && els.length) {
                            o.els = [];
                            for (var i = 0; i < els.length; i++) {
                                o.els.push(els[i]);
                            }
                            o.els.sort(function (a, b) {
                                return a.index - b.index;
                            });
                            o.t = 0;
                            if (o.position.indexOf('center') === 0) {
                                o.t = !f ? (o.w.innerHeight + o.el.offsetHeight) / 2 : (o.w.innerHeight - o.els[o.els.length - 1].offsetHeight) / 2 - o.mt;
                            } else {
                                o.t = !f ? o.el.offsetHeight + o.mt : 0;
                            }
                            i = o.els.length;
                            while (i--) {
                                o.wrap.ownerDocument.getElementById(o.els[i].id).index = i - o.els.length;
                                if (~o.position.indexOf('top')) {
                                    o.wrap.ownerDocument.getElementById(o.els[i].id).style.top = o.t + 'px';
                                } else {
                                    o.wrap.ownerDocument.getElementById(o.els[i].id).style.bottom = o.t + 'px';
                                }
                                o.t += o.els[i].offsetHeight + o.mt;
                                if (o.closeall && o.el !== els[i]) {
                                    o.els[i].close();
                                }
                            }
                        }
                    },
                    onclose: function (e, obj) { }
                };
                for (var k in a) {
                    if (a.hasOwnProperty(k) && typeof o[k] !== 'undefined') {
                        o[k] = a[k];
                    }
                }
                o.timer = 0;
                o.position = o.position.split(' ');
                if (evo.popupLastIndex) {
                    o.zIndex = evo.popupLastIndex++;
                } else {
                    evo.popupLastIndex = o.zIndex;
                }
                o.uid = a.url ? evo.urlToUid(a.url) : evo.toHash(a);
                o.className = 'evo-popup';
                if (typeof o.wrap === 'string') {
                    o.wrap = d.querySelector(o.wrap);
                }
                o.w = o.wrap.ownerDocument.defaultView || o.wrap.ownerDocument.parentWindow;
                if (o.overlay) {
                    if (o.wrap.querySelector('.evo-popup-overlay')) {
                        o.o = o.wrap.querySelector('.evo-popup-overlay');
                        o.o.style.zIndex = o.zIndex - 1;
                    } else {
                        o.o = d.createElement('div');
                        o.o.className = 'evo-popup-overlay';
                        o.o.style.zIndex = o.zIndex - 1;
                        o.wrap.appendChild(o.o);
                        o.wrap.style.overflow = 'hidden';
                    }
                }
                o.el = o.wrap.ownerDocument.getElementById('evo-popup-' + o.uid);
                if (o.el) {
                    clearTimeout(o.el.timer);
                    o.el.index = 0;
                    o.el.classList.remove('in');
                    o.el.classList.add('show');
                    o.el.style.zIndex = o.zIndex;
                    o.el.dataset.position = o.position.join(':');
                    o.mt = parseFloat(getComputedStyle(o.el).marginTop);
                    o.el.close = o.close;
                    o.show();
                } else {
                    o.el = d.createElement('div');
                    o.el.id = 'evo-popup-' + o.uid;
                    o.el.close = o.close;
                    o.el.index = 0;
                    o.el.style.position = 'fixed';
                    o.el.style.width = !/[^[0-9]/.test(o.width) ? o.width + 'px' : o.width;
                    o.el.style.height = !/[^[0-9]/.test(o.height) ? o.height + 'px' : o.height;
                    o.el.style.zIndex = o.zIndex;
                    o.el.style.margin = o.margin;
                    o.el.className = o.className + ' alert alert-' + o.type + ' ' + o.addclass + (o.animation ? ' animation ' + o.animation : '');
                    o.el.dataset.position = o.position.join(':');
                    if (o.showclose) {
                        o.el.innerHTML += '<div class="evo-popup-close close">&times;</div>';
                    }
                    if (o.title) {
                        o.header = document.createElement('div');
                        if (o.icon !== 'none') {
                            o.header.innerHTML += '<i class="evo-icon evo-icon-fw ' + (o.icon ? o.icon : 'evo-icon-' + ({error: 'alert-circle', warning: 'alert-triangle', success: 'circle-check', info: 'info-circle'}[o.type] || 'info-circle')) + '"></i>';
                        }
                        o.header.innerHTML += o.title;
                        o.header.className = 'evo-popup-header';
                        o.el.appendChild(o.header);
                    }
                    o.el.innerHTML += '<div class="evo-popup-body"></div>';
                    o.wrap.appendChild(o.el);
                    o.mt = parseFloat(getComputedStyle(o.el).marginTop);
                    if (o.maxheight) {
                        o.maxheight = /(%)/.test(o.maxheight) ? (o.w.innerHeight - o.el.offsetHeight - o.mt) / 100 * parseInt(o.maxheight) : o.maxheight;
                        o.el.lastChild.style.overflowY = 'auto';
                        o.el.lastChild.style.maxHeight = o.maxheight + 'px';
                    }
                    if (o.url) {
                        o.draggable = 1;
                        if (o.iframe === 'iframe') {
                            o.resize = 1;
                            o.uid = evo.urlToUid(a.url);
                            o.el.className += ' ' + o.addclass + ' ' + o.className + '-iframe';
                            o.el.id = 'evo-popup-' + o.uid;
                            d.getElementById('mainloader').className = 'show';
                            o.frame = d.createElement('iframe');
                            o.frame.width = '100%';
                            o.frame.height = '100%';
                            o.frame.frameBorder = '0';
                            o.frame.src = o.url;
                            o.frame.onload = function (e) {
                                e.target.contentWindow.opener = o.w;
                                a.url = e.target.contentWindow.location.href;
                                o.uid = evo.urlToUid(a.url);
                                o.event = e;
                                if (!!e.target.contentWindow.__alertQuit) {
                                    evo.alert(e.target.contentWindow.document.body.querySelector('p').innerHTML);
                                    e.target.contentWindow.document.body.innerHTML = '';
                                    e.target.contentWindow.alert = function () { };
                                } else {
                                    if (evo.getActionFromUrl(a.url, 2) || o.wrap.querySelectorAll('#evo-popup-' + o.uid).length > 1) {
                                        o.el.close();
                                    } else {
                                        if (e.target.contentDocument.querySelectorAll('h1')[0]) {
                                            a.title = e.target.contentDocument.querySelectorAll('h1')[0].innerHTML;
                                        } else if (e.target.contentDocument.title) {
                                            a.title = e.target.contentDocument.title;
                                        }
                                        if (o.header) {
                                            e.target.offsetParent.offsetParent.getElementsByClassName(o.header.className)[0].innerHTML = a.title;
                                        }
                                        e.target.offsetParent.offsetParent.id = 'evo-popup-' + o.uid;
                                        e.target.offsetParent.offsetParent.classList.remove('changed');
                                        //evo.main.onload(e);
                                    }
                                }
                                e.target.contentWindow.close = o.close;
                                evo.main.stopWork();
                            };
                            o.el.lastChild.appendChild(o.frame);
                            o.show();
                        } else {
                            var xhr = new XMLHttpRequest();
                            xhr.open(o.method, o.url, true);
                            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                            xhr.setRequestHeader('X-REQUESTED-WITH', 'XMLHttpRequest');
                            if (new URL(o.url, d.baseURI).origin === w.location.origin && evo.tabsCsrfToken()) {
                                xhr.setRequestHeader('X-CSRF-TOKEN', evo.tabsCsrfToken());
                            }
                            if (o.dataType) {
                                xhr.responseType = o.dataType;
                            }
                            xhr.onload = function () {
                                if (this.readyState === 4) {
                                    o.el.className += ' ' + o.className + '-ajax';
                                    if (o.dataType === 'document') {
                                        if (o.selector) {
                                            var r = this.response.documentElement.querySelector(o.selector);
                                            if (r) {
                                                o.el.lastChild.innerHTML += r.innerHTML;
                                            }
                                        } else {
                                            o.el.lastChild.innerHTML += this.response.body.innerHTML;
                                        }
                                    } else {
                                        o.el.lastChild.innerHTML += this.response;
                                    }
                                    o.show();
                                }
                            };
                            xhr.send(o.data);
                        }
                    } else {
                        o.el.lastChild.innerHTML += o.content;
                        o.show();
                    }
                }
                return o;
            }
        },
        alert: function (m, t) {
            evo.popup({
                type: t || 'warning',
                title: 'Evolution CMS :: Alert',
                position: 'top center alertQuit',
                content: m,
                wrap: 'body'
            });
        },
        title: function (t) {
            t = t && t.replace(/<\/?[^>]+>/g, ' ').replace(/[\n\t\r]/g, '').trim() || '';
            return d.title = (t && t + ' - ') + this.config.manager_title;
        },
        // A tab title is a page heading copied as markup. The tab places an icon only as a direct child of
        // .tab-title, so a heading that wraps it (<span class="pagetitle-icon"><i ...></i></span>) left it
        // stranded in the corner: unwrap such icons and drop the heading's indentation around them.
        tabTitle: function (html) {
            return String(html === undefined || html === null ? '' : html)
                .replace(/<(span|div)\b[^>]*>\s*(<i\b[^>]*>\s*<\/i>|<svg\b[\s\S]*?<\/svg>)\s*<\/\1>/gi, '$2')
                .replace(/^\s*(<i\b[^>]*>\s*<\/i>|<svg\b[\s\S]*?<\/svg>)\s*/i, '$1')
                .trim();
        },
        // Tree titles reach scripts as text: dataset and inline handler arguments are already decoded,
        // so "&lt;img onerror&gt;" in the markup is "<img onerror>" here. Escape before any innerHTML.
        escapeHtml: function (t) {
            return String(t === undefined || t === null ? '' : t).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        },
        getWindowDimension: function () {
            var a = 0,
                b = 0,
                c = d.documentElement,
                e = d.body;
            if (typeof (w.innerWidth) === 'number') {
                a = w.innerWidth;
                b = w.innerHeight;
            } else if (c && (c.clientWidth || c.clientHeight)) {
                a = c.clientWidth;
                b = c.clientHeight;
            } else if (e && (e.clientWidth || e.clientHeight)) {
                a = e.clientWidth;
                b = e.clientHeight;
            }
            return {
                'width': a,
                'height': b
            };
        },
        hideDropDown: function (e) {
            e = e || w.event || w.main.event;
            if (tree.ca === 'open' || tree.ca === '') {
                evo.tree.setSelectedByContext();
            }
            if (evo.tree.ctx !== null) {
                d.getElementById(evo.frameset).removeChild(evo.tree.ctx);
                evo.tree.ctx = null;
            }
            if (!/dropdown\-item/.test(e.target.className)
                //&& !(e && ("click" === e.type && /form|label|input|textarea|select/i.test(e.target.tagName)))
            ) {
                var els = d.querySelectorAll('.dropdown.show'),
                    n = null,
                    t = e.target || e.target.parentNode,
                    i;
                if (typeof t.dataset.toggle !== 'undefined') {
                    n = d.querySelector(t.dataset.toggle);
                } else if (t.classList.contains('dropdown-toggle')) {
                    n = t.offsetParent;
                }
                for (i = 0; i < els.length; i++) {
                    if (n !== els[i]) {
                        els[i].classList.remove('show');
                    }
                }
                els = w.main && w.main.document.querySelectorAll('.dropdown.show') || [];
                for (i = 0; i < els.length; i++) {
                    if (n !== els[i]) {
                        els[i].classList.remove('show');
                    }
                }
            }
        },
        XHR: function () {
            return 'XMLHttpRequest' in w ? new XMLHttpRequest() : new ActiveXObject('Microsoft.XMLHTTP');
        },
        // ownToken: send only the token the URL itself carries
        get: function (a, b, c, ownToken) {
            var x = this.XHR();
            x.open('GET', a, true);
            x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
            if (!ownToken && new URL(a, d.baseURI).origin === w.location.origin && evo.tabsCsrfToken()) {
                x.setRequestHeader('X-CSRF-TOKEN', evo.tabsCsrfToken());
            }
            if (c) x.responseType = c;
            x.onload = function () {
                if (this.status === 200 && typeof b === 'function') {
                    return b(this.response);
                }
            };
            x.send();
        },
        post: function (a, b, c, t) {
            var x = this.XHR(),
                f = '';
            if (typeof b === 'function') {
                t = c;
                c = b;
            } else if (typeof b === 'object') {
                var e = [],
                    i = 0,
                    k;
                for (k in b) {
                    if (b.hasOwnProperty(k)) e[i++] = k + '=' + b[k];
                }
                f = e.join('&');
            } else if (typeof b === 'string') {
                f = b;
            }
            x.open('POST', a, true);
            x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
            x.setRequestHeader('X-REQUESTED-WITH', 'XMLHttpRequest');
            if (new URL(a, d.baseURI).origin === w.location.origin && evo.tabsCsrfToken()) {
                x.setRequestHeader('X-CSRF-TOKEN', evo.tabsCsrfToken());
            }
            if (t) x.responseType = t;
            x.onload = function () {
                if (this.readyState === 4 && c !== u) {
                    return c(this.response);
                }
            };
            x.send(f);
        },
        pxToRem: function (a) {
            return a / parseInt(w.getComputedStyle(d.documentElement).fontSize);
        },
        remToPx: function (a) {
            return a * parseInt(w.getComputedStyle(d.documentElement).fontSize);
        },
        toHash: function (a) {
            a = String(JSON.stringify(a));
            var b = 0, c, i;
            if (a.length === 0) return b;
            for (i = 0; i < a.length; i++) {
                c = a.charCodeAt(i);
                b = (b << 5) - b + c;
                b = b & b;
            }
            return Math.abs(b).toString();
        },
        urlToUid: function (a) {
            var b = '',
                c;
            a = evo.normalizeUrl(a);
            if (a) {
                c = evo.getActionFromUrl(a);
                if (c) {
                    if (evo.typesactions[c]) {
                        b += '&type=' + evo.typesactions[c];
                    } else {
                        b += '&a=' + c;
                    }
                }
                if (evo.main.getQueryVariable('id', a)) {
                    b += '&id=' + evo.main.getQueryVariable('id', a);
                }
                if (evo.main.getQueryVariable('type', a)) {
                    b += '&type=' + evo.main.getQueryVariable('type', a);
                }
                if (!b && a) {
                    b = '&url=' + a;
                }
                b = evo.toHash(b);
            }
            return b;
        },
        getActionFromUrl: function (a, b) {
            if (typeof b !== 'undefined') {
                return parseInt(evo.main.getQueryVariable('a', a)) === parseInt(b);
            } else {
                return parseInt(evo.main.getQueryVariable('a', a));
            }
        },
        normalizeUrl(url) {
            url = url.replace(new RegExp(evo.EVO_MANAGER_URL, 'g'), '');
            url = url.replace(/^index\.php/, '');
            url = url.replace(/^#/, '');
            return url;
        },
        getLockedElements: function (a, b, c) {
            if (evo.typesactions[a] && b) {
                evo.post(evo.EVO_MANAGER_URL + 'media/style/' + evo.config.theme + '/ajax.php', {
                    a: 'getLockedElements',
                    id: encodeURIComponent(evo.main.getQueryVariable('id', evo.normalizeUrl(w.main.location.href))),
                    type: evo.typesactions[evo.getActionFromUrl(evo.normalizeUrl(w.main.location.href))]
                }, c);
            }
        },
        dragging: function (a, b) {
            this.dragging.init = function (a, b) {
                var c = {
                        resize: !1,
                        minWidth: 50,
                        minHeight: 50,
                        wrap: document,
                        opacity: '0.65',
                        classDrag: 'drag',
                        classResize: 'resize',
                        handler: '',
                        onstart: function (e, obj) { },
                        onstop: function (e, obj) { },
                        ondrag: function (e, obj) { },
                        onresize: function (e, obj) { }
                    },
                    f = {
                        x: 0,
                        y: 0,
                        elmX: 0,
                        elmY: 0,
                        border: 5,
                        isdrag: !1,
                        isresize: !1,
                        onTop: 0,
                        onLeft: 0,
                        onRight: 0,
                        onBottom: 0,
                        handlerHeight: a.offsetHeight,
                        borders: document.createElement('div')
                    },
                    s = evo.extend(this, c, b, f);
                this.el = a;
                this.borders.className = 'border-outline';
                this.borders.innerHTML = '<i class="bo-left"></i><i class="bo-top"></i><i class="bo-right"></i><i class="bo-bottom"></i>';
                if (this.classDrag) this.el.classList.add(this.classDrag);
                if (this.classResize) this.el.classList.add(this.classResize);
                this.el.insertBefore(this.borders, this.el.firstChild);
                if (this.handler && this.el.getElementsByClassName(this.handler)[0]) {
                    this.handler = this.el.getElementsByClassName(this.handler)[0];
                    this.handlerHeight = this.handler.offsetHeight;
                }
                this.el.onmousedown = function (e) {
                    s.mousedown(e);
                };
                this.el.ontouchstart = function (e) {
                    s.mousedown(e.changedTouches[0]);
                };
                this.wrap.addEventListener('mousemove', function (e) {
                    s.calc(e);
                }, false);
                this.wrap.addEventListener('touchmove', function (e) {
                    s.calc(e.changedTouches[0]);
                }, false);
            };
            this.dragging.init.prototype = {
                mousedown: function (e) {
                    if (e.target.classList.contains('close')) {
                        return;
                    }
                    e = document.all ? window.event : e;
                    var s = this,
                        x = document.all ? window.event.clientX : e.clientX,
                        y = document.all ? window.event.clientY : e.clientY,
                        style = w.getComputedStyle(this.el);
                    this.elmX = (x - this.el.offsetLeft + parseInt(style.marginLeft));
                    this.elmY = (y - this.el.offsetTop + parseInt(style.marginTop));
                    this.el.position = this.el.getBoundingClientRect();
                    this.el.style.position = 'fixed';
                    this.el.style.transitionDuration = '0s';
                    this.el.style.webkitTransitionDuration = '0s';
                    this.el.style.left = this.el.offsetLeft - parseInt(style.marginLeft) + 'px';
                    this.el.style.top = this.el.offsetTop - parseInt(style.marginTop) + 'px';
                    this.el.style.right = 'auto';
                    this.el.style.bottom = 'auto';
                    this.el.style.width = this.el.position.width + 'px';
                    this.el.style.height = this.el.position.height + 'px';
                    if (e.target.parentNode === this.borders) {
                        this.isresize = this.resize;
                        this.el.classList.add('is-resize');
                    } else {
                        if (!this.handler || (this.handler && e.target === this.handler)) {
                            this.isdrag = true;
                            this.el.classList.add('is-drag');
                        }
                    }
                    if (typeof this.start === 'function') {
                        this.onstart(e, this.el);
                    }
                    if (e.preventDefault) {
                        e.preventDefault();
                    } else {
                        document.onselectstart = function () {
                            return false;
                        };
                    }
                    this.wrap.onmousemove = function (e) {
                        s.mousemove(e);
                    };
                    this.wrap.ontouchmove = function (e) {
                        s.mousemove(e.changedTouches[0]);
                        e.stopPropagation();
                    };
                    this.wrap.onmouseup = function (e) {
                        s.mouseup(e);
                    };
                    this.wrap.ontouchend = function (e) {
                        s.mouseup(e.changedTouches[0]);
                        e.stopPropagation();
                    };
                },
                mousemove: function (e) {
                    var x = document.all ? window.event.clientX : e.clientX,
                        y = document.all ? window.event.clientY : e.clientY;
                    if (this.isresize) {
                        if (this.onRight) this.el.style.width = Math.max(x - this.el.position.left + (this.el.position.width - this.x), this.minWidth) + 'px';
                        if (this.onBottom) this.el.style.height = Math.max(y - this.el.position.top + (this.el.position.height - this.y), this.minHeight) + 'px';
                        if (this.onLeft) {
                            this.width = Math.max(this.el.position.left - x + this.el.position.width + this.x, this.minWidth);
                            if (this.width > this.minWidth) {
                                this.el.style.width = this.width + 'px';
                                this.el.style.left = x - this.elmX + 'px';
                            }
                        }
                        if (this.onTop) {
                            var currentHeight = Math.max(this.el.position.top - y + this.el.position.height + this.y, this.minHeight);
                            if (currentHeight > this.minHeight) {
                                this.el.style.height = currentHeight + 'px';
                                this.el.style.top = y - this.elmY + 'px';
                            }
                        }
                        if (typeof this.onresize === 'function') {
                            this.onresize(e, this.el);
                        }
                    } else if (this.isdrag) {
                        this.el.style.opacity = this.opacity;
                        this.el.style.left = x - this.elmX + 'px';
                        this.el.style.top = y - this.elmY + 'px';
                        if (typeof this.drag === 'function') {
                            this.ondrag(e, this.el);
                        }
                    }
                },
                mouseup: function (e) {
                    if (this.isdrag || this.isresize) {
                        this.el.classList.remove('is-resize');
                        this.el.classList.remove('is-drag');
                        this.el.style.opacity = '';
                        this.el.style.transitionDuration = '';
                        this.el.style.webkitTransitionDuration = '';
                        this.el.position = this.el.getBoundingClientRect();
                        this.isdrag = false;
                        this.isresize = false;
                        this.wrap.onmousemove = null;
                        this.wrap.onselectstart = null;
                        if (typeof this.stop === 'function') {
                            this.onstop(e, this.el);
                        }
                    }
                },
                calc: function (e) {
                    if (this.isresize || this.isdrag) {
                        return;
                    }
                    this.x = e.clientX - this.el.offsetLeft;
                    this.y = e.clientY - this.el.offsetTop;
                    if (this.resize) {
                        this.onTop = this.y < this.border;
                        this.onLeft = this.x < this.border;
                        this.onRight = this.x >= this.el.offsetWidth - this.border;
                        this.onBottom = this.y >= this.el.offsetHeight - this.border;
                        if (this.onRight && this.onBottom || this.onLeft && this.onTop) {
                            this.el.style.cursor = 'nwse-resize';
                        } else if (this.onRight && this.onTop || this.onBottom && this.onLeft) {
                            this.el.style.cursor = 'nesw-resize';
                        } else if (this.onRight || this.onLeft) {
                            this.el.style.cursor = 'ew-resize';
                        } else if (this.onBottom || this.onTop) {
                            this.el.style.cursor = 'ns-resize';
                        } else if (this.x > 0 && this.y > 0 && (this.x < this.el.offsetWidth && this.y <= this.handlerHeight && this.y >= this.border)) {
                            this.el.style.cursor = 'move';
                        } else {
                            this.el.style.cursor = 'default';
                        }
                    } else {
                        if (this.x > 0 && this.y > 0 && (this.x < this.el.offsetWidth && this.y <= this.handlerHeight && this.y >= this.border)) {
                            this.el.style.cursor = 'move';
                        }
                    }
                }
            };
            return new this.dragging.init(a, b);
        },
        setTypeIcon: function (a) {
            if (String(a) === '53') {
                return evo.style.icon_info_circle;
            }
            var b = '';
            switch (this.typesactions[a]) {
                case 1:
                    b = evo.style.icon_template;
                    break;
                case 2:
                    b = evo.style.icon_tv;
                    break;
                case 3:
                    b = evo.style.icon_chunk;
                    break;
                case 4:
                    b = evo.style.icon_code;
                    break;
                case 5:
                    b = evo.style.icon_plugin;
                    break;
                case 6:
                    b = evo.style.icon_element;
                    break;
                case 7:
                    b = evo.style.icon_edit;
                    break;
                default:
                    b = evo.style.icon_circle;
            }
            return b;
        },
        animate: function (a, b, c, d) {
            if (!a || !b || typeof b !== 'object') return;
            var e = 'px';
            if (typeof c === 'function') {
                d = c;
                c = null;
            }
            c = c || 64;
            d = typeof d !== 'function' ? function () { } : d;
            var f = getComputedStyle(a);
            for (var k in b) {
                if (b.hasOwnProperty(k)) {
                    if (k === 'opacity') {
                        e = '';
                    }
                    var g = f[k];
                    if (k === 'scrollLeft') {
                        g = a.scrollLeft;
                    } else if (k === 'scrollTop') {
                        g = a.scrollTop;
                    }
                    b[k] = {
                        start: parseInt(g),
                        end: b[k],
                        unit: e
                    };
                }
            }
            var h = performance.now();
            requestAnimationFrame(function animate(i) {
                var l = (h > i ? h - i : i - h) / c;
                if (l > 1) {
                    l = 1;
                }
                for (var k in b) {
                    if (b.hasOwnProperty(k)) {
                        var m = b[k]['start'] + ((b[k]['end'] - b[k]['start']) * l);
                        if (k === 'scrollLeft') {
                            a.scrollLeft = m;
                        } else if (k === 'scrollTop') {
                            a.scrollTop = m;
                        } else {
                            a.style[k] = m + b[k]['unit'];
                        }
                    }
                }
                if (l < 1) {
                    requestAnimationFrame(animate);
                } else {
                    d.call(a);
                }
            });
        }
    });
    w.mainMenu = {};
    w.mainMenu.stopWork = function () {
        evo.main.stopWork();
    };
    w.mainMenu.work = function () {
        evo.main.work();
    };
    w.mainMenu.reloadtree = function () {
        //console.log('mainMenu.reloadtree()');
        if (evo.plugins.ElementsInTree) {
            setTimeout('reloadElementsInTree()', 50);
        }
        if (evo.config.global_tabs) {
            setTimeout('evo.tree.restoreTree()', 100);
        }
    };
    w.mainMenu.startrefresh = function (a) {
        //console.log('mainMenu.startrefresh(' + a + ')');////
        if (a === 1) {
            //setTimeout('evo.tree.restoreTree()', 50)
        }
        if (a === 2) {
            //evo.tree.restoreTree();
        }
        if (a === 9) {
            evo.tree.restoreTree();
        }
        if (a === 10) {
            w.location.href = evo.EVO_MANAGER_URL;
        }
    };
    w.mainMenu.hideTreeFrame = function () {
        evo.resizer.setWidth(0);
    };
    w.mainMenu.defaultTreeFrame = function () {
        evo.resizer.setDefaultWidth();
    };
    w.tree = {};
    w.tree.ca = 'open';
    w.tree.document = document;
    w.tree.saveFolderState = function () { };
    w.tree.updateTree = function () {
        //console.log('tree.updateTree()');
        evo.tree.updateTree();
    };
    w.tree.restoreTree = function () {
        //console.log('tree.restoreTree()');
        evo.tree.restoreTree();
    };
    w.tree.resizeTree = function () {
        //console.log('tree.resizeTree() off')
    };
    w.onbeforeunload = function () {
        var a = w.main.frameElement.contentWindow,
            url = evo.normalizeUrl(a.location.href);
        if (evo.getActionFromUrl(url, 27)) {
            // the id comes decoded from the frame address: encoded, it cannot add parameters such as a second `a`
            evo.get(evo.EVO_MANAGER_URL + '?a=67&type=7&id=' + encodeURIComponent(evo.main.getQueryVariable('id', url)));
        }
    };
    d.addEventListener('DOMContentLoaded', function () {
        evo.init();
    });
})(window, document, undefined);

(function () {
    if (!Element.prototype.closest) {
        Element.prototype.closest = function (a) {
            var b = this,
                c, d;
            ['matches', 'webkitMatchesSelector', 'mozMatchesSelector', 'msMatchesSelector', 'oMatchesSelector'].some(function (fn) {
                if (typeof document.body[fn] === 'function') {
                    c = fn;
                    return true;
                }
                return false;
            });
            if (b && c && b[c](a)) return b;
            while (b) {
                d = b.parentElement;
                if (d && c && d[c](a)) return d;
                b = d;
            }
            return null;
        };
    }
})();

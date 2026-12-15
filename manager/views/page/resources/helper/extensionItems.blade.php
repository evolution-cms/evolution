@if(isset($extensionItems) && $extensionItems->count() > 0)
    {{-- a category id is never negative, and the panel prints only positive ones --}}
    @component('manager::partials.panelCollapse', ['name' => $tabIndexPageName . '_content', 'id' => -1, 'title' => ManagerTheme::getLexicon('elements_from_extensions')])
        <ul class="elements">
            @foreach($extensionItems as $item)
                <li>
                    <div class="rTable">
                        <div class="rTableRow">
                            <div class="mainCell elements_description">
                                <span class="rTableRowTitle">
                                    @if($item['url'] === '')
                                        <span class="man_el_name">
                                    @else
                                        <a class="man_el_name" target="main" href="{{ $item['url'] }}">
                                    @endif
                                        {{ icon_html($item['icon'] ?: $itemIcon) }}
                                        {{ $item['name'] }}
                                        <span class="elements_descr">{{ $item['description'] }}</span>
                                    @if($item['url'] === '')
                                        </span>
                                    @else
                                        </a>
                                    @endif
                                    @if(ManagerTheme::getTextDir() !== 'ltr')
                                    &rlm;
                                    @endif
                                </span>
                            </div>
                            <div class="btnCell">
                                <ul class="elements_buttonbar">
                                    @if($item['url'] !== '')
                                        <li>
                                            <a href="{{ $item['url'] }}" target="main" title="{{ ManagerTheme::getLexicon('run_module') }}">
                                                <i class="{{ $_style['icon_play'] }}"></i>
                                            </a>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endcomponent
@endif

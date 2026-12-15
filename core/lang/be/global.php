<?php
$modx_lang_attribute = 'be'; // Manager HTML/XML Language Attribute see http://en.wikipedia.org/wiki/ISO_639-1
$modx_manager_charset = 'UTF-8';
$evo_lang_attribute = 'be'; // Manager HTML/XML Language Attribute see http://en.wikipedia.org/wiki/ISO_639-1
$evo_manager_charset = 'UTF-8';
setlocale(LC_ALL, 'be_BY.UTF-8');

$_lang["about_msg"] = 'Evolution CMS - гэта <a href="https://evo.im/" target="_blank">PHP-прылажэнне і сістэма кіравання кантэнтам</a>, якая дзейнічае пад ліцэнзіяй <a href="https://www.gnu.org/licenses/gpl-3.0.html">GNU GPL.</a>';
$_lang["about_title"] = 'Аб Evolution CMS';

// days
$_lang["monday"] = 'Панядзелак';
$_lang["tuesday"] = 'Аўторак';
$_lang["wednesday"] = 'Серада';
$_lang["thursday"] = 'Чацвер';
$_lang["friday"] = 'Пятніца';
$_lang["saturday"] = 'Субота';
$_lang["sunday"] = 'Нядзеля';

// templates
$_lang["template"] = 'Шаблон';
$_lang["templates"] = 'Шаблоны';
$_lang['templatecontroller'] = 'Кантролер шаблону';
$_lang["template_assignedtv_tab"] = 'Прызначаныя зменныя шаблону';
$_lang["template_code"] = 'Код шаблону (HTML)';
$_lang["template_desc"] = 'Апісанне';
$_lang["template_edit_tab"] = 'Рэдагаваць шаблон';
$_lang["template_inuse"] = 'Гэты шаблон выкарыстоўваецца. Калі ласка, усталюйце для дакументаў, якія выкарыстоўваюць гэты шаблон, іншы шаблон. Дакументы, якія выкарыстоўваюць гэты шаблон:';
$_lang["template_management_msg"] = 'Выберыце, які шаблон вы хочаце змяніць.';
$_lang["template_msg"] = 'Стварэнне і рэдагаванне шаблонаў. Змененыя або новыя шаблоны не будуць бачныя на кэшаваных старонках вашага сайта, пакуль кэш не будзе ачышчаны, аднак вы можаце выкарыстоўваць функцыю папярэдняга прагляду на старонцы, каб убачыць шаблон у дзеянні.';
$_lang["template_name"] = 'Імя шаблона';
$_lang["template_no_tv"] = 'Гэтаму шаблону яшчэ не было прызначана зменных шаблону.';
$_lang["template_not_found"] = 'Шаблон #%s не знойдзены: ён быў выдалены або ніколі не існаваў. Выберыце іншы шаблон у рэдактары рэсурсу.';
$_lang["template_notassigned_tv"] = 'Гэтыя зменныя шаблону даступныя для прызначэння.';
$_lang["template_reset_all"] = 'Скінуць усе старонкі, каб выкарыстоўваць шаблон па змаўчанні';
$_lang["template_reset_specific"] = 'Скінуць толькі старонкі «%s».';
$_lang["template_assigned_blade_file"] = 'Адпаведны файл шаблону';
$_lang["template_create_blade_file"] = 'Стварыць файл шаблону пры захаванні';
$_lang["template_selectable"] = 'Шаблон, які можна выбраць пры стварэнні або рэдагаванні рэсурсаў.';
$_lang["template_title"] = 'Стварыць/рэдагаваць шаблон';
$_lang["template_tv_edit"] = 'Адрэдагуйце парадак сартавання TV';
$_lang["template_tv_edit_message"] = 'Перацягніце, каб змяніць парадак зменных шаблона для гэтага шаблона.';
$_lang["template_tv_edit_title"] = 'Зменны парадак сартавання шаблона';
$_lang["template_tv_msg"] = 'Зменныя шаблона, прызначаныя гэтаму шаблону, пералічаны ніжэй.';

// tmplvars
$_lang["tv"] = 'TV';
$_lang["tmplvar"] = 'Зменная шаблону';
$_lang["tmplvars"] = 'Зменныя шаблону';
$_lang["tmplvar_access_msg"] = 'Выберыце групы рэсурсаў, якім дазволена змяняць змест або значэнне гэтай зменнай шаблону.';
$_lang["tmplvar_change_template_msg"] = 'Змяненне гэтага шаблона прывядзе да перазагрузкі зменных шаблону на старонцы, страты ўсіх незахаваных змяненняў.\n\n Вы ўпэўнены, што хочаце змяніць гэты шаблон?';
$_lang["tmplvar_inuse"] = 'Наступныя рэсурсы зараз выкарыстоўваюць гэтую зменную шаблону. Каб працягнуць аперацыю выдалення, націсніце кнопку «Выдаліць», у адваротным выпадку націсніце кнопку «Адмена».';
$_lang["tmplvar_tmpl_access"] = 'Доступ да шаблону';
$_lang["tmplvar_tmpl_access_msg"] = 'Выберыце шаблоны, якім дазволены доступ/апрацоўка гэтай зменнай шаблону.';
$_lang["tmplvars_binding_msg"] = 'Увядзіце @, каб выбраць прывязку даных';
$_lang["tmplvars_caption"] = 'Надпіс';
$_lang["tmplvars_default"] = 'Значэнне па змаўчанні';
$_lang["tmplvars_description"] = 'Апісанне';
$_lang["tmplvars_elements"] = 'Значэнні опцыі ўводу';
$_lang["tmplvars_inherited"] = 'Значэнне атрымана ў спадчыну';
$_lang["tmplvars_management_msg"] = 'Кіруйце дадатковымі зменнымі шаблонаў для вашых рэсурсаў.';
$_lang["tmplvars_msg"] = 'Тут дадайце або адрэдагуйце зменныя шаблону. Зменныя шаблона павінны быць прызначаны шаблонам, каб атрымаць доступ да іх з сніпетаў і рэсурсаў.';
$_lang["tmplvars_name"] = 'Імя зменнай шаблону';
$_lang["tmplvars_novars"] = 'Зменныя шаблону не знойдзены.';
$_lang["tmplvars_rank"] = 'Парадак сартавання';
$_lang["tmplvars_rank_edit_message"] = 'Перацягніце, каб змяніць парадак зменных шаблону.';
$_lang["tmplvars_reset_params"] = 'Скінуць параметры';
$_lang["tmplvars_title"] = 'Стварэнне/рэдагаванне зменнай шаблону';
$_lang["tmplvars_type"] = 'Тып уводу';
$_lang["tmplvars_widget"] = 'Віджэт';
$_lang["tmplvars_widget_prop"] = 'Уласцівасці віджэта';
$_lang["role_modules_tab"] = 'Модулі';
$_lang["role_modules_msg"] = 'Модулі, якія дазволена запускаць гэтай ролі. Модуль, які ніхто не абмежаваў, застаецца даступным усім ролям — зніміце адзнаку, каб абмежаваць яго.';
$_lang["role_modules_admin_msg"] = 'Роля адміністратара можа запускаць любыя модулі.';
$_lang["role_modules_none"] = 'Модулі яшчэ не ўсталяваны.';
$_lang["role_no_tv"] = 'Гэтай ролі яшчэ не было прызначана зменных.';
$_lang["role_notassigned_tv"] = 'Гэтыя зменныя даступныя для прызначэння.';
$_lang["role_tv_msg"] = 'Зменныя, прызначаныя гэтай ролі, пералічаны ніжэй.';
$_lang["tmplvar_roles_access_msg"] = 'Выберыце ролі, якім дазволены доступ/апрацоўка гэтай зменнай шаблону.';

// snippets
$_lang["snippet"] = 'Сніпет';
$_lang["snippets"] = 'Сніпеты';
$_lang["snippet_code"] = 'Код сніпета (php)';
$_lang["snippet_desc"] = 'Апісанне';
$_lang["snippet_execonsave"] = 'Выканаць сніпет пасля захавання.';
$_lang["snippet_management_msg"] = 'Выберыце сніпет, які вы хочаце адрэдагаваць.';
$_lang["snippet_msg"] = 'Дадаць/рэдагаваць сніпет. Сніпеты - гэта «неапрацаваны» код PHP, і калі вы чакаеце, што вынік сніпета будзе паказаны ў пэўным пункце шаблона, вам трэба вярнуць значэнне з сніпета.';
$_lang["snippet_name"] = 'Імя сніпета';
$_lang["snippet_properties"] = 'Уласцівасці па змаўчанні';
$_lang["snippet_title"] = 'Стварыць/рэдагаваць сніпет';

// chunks
$_lang["htmlsnippet"] = 'Чанк';
$_lang["htmlsnippets"] = 'Чанкі';
$_lang["htmlsnippet_desc"] = 'Апісанне';
$_lang["htmlsnippet_management_msg"] = 'Выберыце чанк, які вы хочаце адрэдагаваць.';
$_lang["htmlsnippet_msg"] = 'Дадавайце і рэдагуйце чанкі. Чанкі - гэта "сыры" HTML-код, таму любы PHP-код не будзе апрацаваны.';
$_lang["htmlsnippet_name"] = 'Імя чанка';
$_lang["htmlsnippet_title"] = 'Стварыць/рэдагаваць чанк';
$_lang["chunk"] = 'Чанк';
$_lang["chunk_code"] = 'Код чанка (html)';
$_lang["chunk_assigned_file"] = 'Адпаведны файл чанка';
$_lang["chunk_file_unusable_name"] = 'гэтае імя не можа стаць імем файла';
$_lang["chunk_file_not_writable"] = 'Не ўдалося запісаць файл чанка %s, таму нічога не захавана. Праверце імя і правы на каталог чанкаў.';
$_lang["chunk_name_empty"] = 'Чанку, які захоўваецца ў файле, патрэбна імя.';
$_lang["chunk_name_not_utf8"] = 'Гэтае імя не з\'яўляецца сапраўдным UTF-8, таму не можа стаць імем файла.';
$_lang["chunk_name_not_nfc"] = 'У гэтым імені ёсць камбінаваныя сімвалы. Набярыце яго нанова, інакш macOS палічыць яго тым самым файлам, што і іншы запіс таго ж слова.';
$_lang["chunk_name_too_long"] = 'Гэтае імя занадта доўгае для імя файла пасля экранавання спецыяльных сімвалаў.';
$_lang["chunk_name_collides"] = 'Гэтае імя і чанк «%s» дзялілі б адзін файл у Windows і macOS, якія адрозніваюць іх толькі рэгістрам. Перайменуйце адзін з іх.';
$_lang["chunk_multiple_id"] = 'Памылка: некалькі чанкаў маюць адзін і той жа унікальны ідэнтыфікатар.';
$_lang["chunk_no_exist"] = 'Чанка не існуе.';

// plugins
$_lang["plugin"] = 'Плагін';
$_lang["plugins"] = 'Плагіны';
$_lang["plugin_code"] = 'Код плагіна (php)';
$_lang["plugin_config"] = 'Канфігурацыя плагіна';
$_lang["plugin_desc"] = 'Апісанне';
$_lang["plugin_disabled"] = 'Плагін адключаны';
$_lang["plugin_event_msg"] = 'Выберыце падзеі, якія вы хочаце праслухаць з дапамогай гэтага плагіна.';
$_lang["plugin_management_msg"] = 'Выберыце плагін, які вы хочаце змяніць.';
$_lang["plugin_msg"] = 'Дадаць/рэдагаваць плагіны. Плагіны выкарыстоўваюць код PHP, які выклікаецца кожны раз, калі запускаюцца пэўныя сістэмныя падзеі.';
$_lang["plugin_name"] = 'Назва плагіна';
$_lang["plugin_priority"] = 'Рэдагаваць парадак выканання плагіна па падзеі';
$_lang["plugin_priority_instructions"] = 'Перацягніце, каб змяніць парадак убудоў пад кожным загалоўкам падзеі. Першы плагін для выканання павінен ісці ўверсе.';
$_lang["plugin_priority_title"] = 'Парадак выканання плагіна';
$_lang["purge_plugin"] = 'Ачысціць састарэлыя плагіны';
$_lang["purge_plugin_confirm"] = 'Вы ўпэўнены, што жадаеце ачысціць састарэлыя плагіны?';
$_lang["plugin_title"] = 'Стварэнне/рэдагаванне плагіна';

// categories
$_lang["category"] = 'Катэгорыя';
$_lang["categories"] = 'Катэгорыі';
$_lang["category_heading"] = 'Катэгорыя';
$_lang["category_manager"] = 'Менеджэр катэгорый';
$_lang["category_management"] = 'Кіраванне катэгорыямі';
$_lang["category_msg"] = 'Прагляд і рэдагаванне ўсіх элементаў, згрупаваных па катэгорыях.';

// file
$_lang["file_delete_file"] = 'Выдаліць файл';
$_lang["file_delete_folder"] = 'Выдаліць каталог';
$_lang["file_deleted"] = 'Выдалены паспяхова!';
$_lang["file_download_file"] = 'Спампаваць файл';
$_lang["file_download_unzip"] = 'Распакаваць файл';
$_lang["files_download_zip"] = 'Спампаваць ZIP';
$_lang["files_delete_zip"] = 'Выдаліць ZIP';
$_lang["files_zip_in_progress"] = 'ZIP archive is already being created or left over from an earlier request. Delete it before starting a new download.';
$_lang["files_zip_deleted"] = 'ZIP archive was deleted.';
$_lang["files_zip_failed"] = 'ZIP archive could not be created.';
$_lang["files_zip_unavailable"] = 'ZIP downloads are unavailable for this directory.';
$_lang["files_copy_folder"] = 'Капіяваць каталог';
$_lang["files_link"] = 'Спасылка';
$_lang["files_link_broken"] = 'бітая спасылка';
$_lang["files_link_hidden"] = 'па-за файлавым менеджарам або недаступна';
$_lang["files_link_delete"] = 'Выдаліць спасылку';
$_lang["files_link_confirm_delete"] = 'Выдаліць гэтую спасылку? Выдаляецца толькі спасылка; тое, на што яна вядзе, застаецца.';
$_lang["files_delete_selected"] = 'Выдаліць выбраныя элементы';
$_lang["files_confirm_delete_selected"] = 'Вы ўпэўнены, што хочаце выдаліць выбраныя элементы (%s)?\n\nКаталогі выдаляюцца разам з усім іх змесцівам.';
$_lang["files_selection_incomplete"] = 'Вылучанае паступіла не цалкам, таму нічога не выдалена. Перазагрузіце каталог і паспрабуйце зноў.';
$_lang["files_selection_too_large"] = 'Вылучыце для выдалення не больш за %s элементаў за раз.';
$_lang["files_select_hint"] = 'Shift+клік або націсніце і ўтрымлівайце, а потым правядзіце, каб вылучыць некалькі элементаў. Ctrl+клік дадае або прыбірае асобныя элементы. Ctrl+A вылучае ўсё ў гэтым каталогу, Del выдаляе вылучанае.';
$_lang["files_link_deleted"] = 'Спасылка выдаленая.';
$_lang["files_link_not_deleted"] = 'Не ўдалося выдаліць спасылку.';
$_lang["files_folder_copy_links"] = 'Спасылкі не капіююцца (файлавы менеджар не стварае спасылак):';
$_lang["file_unzip_links_skipped"] = 'Архіў змяшчае спасылкі. Файлавы менеджар не стварае спасылак, таму яны не былі распакаваныя:';
$_lang["files_folder_copied"] = 'Каталог скапіяваны паспяхова!';
$_lang["files_folder_not_copied"] = 'Не ўдалося скапіяваць каталог.';
$_lang["files_folder_exists"] = 'Файл або каталог з такой назвай ужо існуе.';
$_lang["files_folder_copy_skipped"] = '%d элемент(аў) не скапіявана: у вас няма да іх доступу, або іх нельга ствараць тут.';
$_lang["file_folder_chmod_error"] = 'Немагчыма змяніць дазволы. Вам трэба змяніць дазволы па-за Evolution CMS.';
$_lang["file_folder_created"] = 'Каталог створаны паспяхова!';
$_lang["file_folder_deleted"] = 'Каталог выдалены паспяхова!';
$_lang["file_folder_not_created"] = 'Немагчыма стварыць каталог';
$_lang["file_folder_not_deleted"] = 'Немагчыма выдаліць каталог. Перад выдаленнем пераканайцеся, што ён пусты.';
$_lang["file_not_deleted"] = 'Не выдалены!';
$_lang["file_not_saved"] = 'Немагчыма захаваць файл. Пераканайцеся, што мэтавы каталог даступны для запісу!';
$_lang["file_saved"] = 'Файл захаваны паспяхова!';
$_lang["file_unzip"] = 'Файл распакаваны паспяхова!';
$_lang["file_unzip_fail"] = 'Не атрымалася распакаваць файл!';

// files
$_lang["files"] = 'Файлы';
$_lang["files_files"] = 'Файлы';
$_lang["files_access_denied"] = 'Доступ забаронены!';
$_lang["files_data"] = 'даныя';
$_lang["files_dir_listing"] = 'Спіс каталога для:';
$_lang["files_directories"] = 'Даведнікі';
$_lang["files_directory_is_empty"] = 'Гэты каталог пусты.';
$_lang["files_dirwritable"] = 'Даступны для запісу каталог?';
$_lang["files_editfile"] = 'Рэдагаваць файл';
$_lang["files_file_type"] = 'Тып файла:';
$_lang["files_filename"] = 'Імя файла';
$_lang["files_fileoptions"] = 'Параметры';
$_lang["files_filesize"] = 'Памер файла';
$_lang["files_filetype_notok"] = 'Загрузка такога тыпу файлаў забароненая!';
$_lang["files_management"] = 'Кіраванне файламі';
$_lang["files_management_no_permission"] = 'У вас недастаткова правоў для прагляду або рэдагавання гэтых файлаў. Папрасіце адміністратара дазволіць вам доступ да <b>%s.</b>';
$_lang["files_modified"] = 'Зменены';
$_lang["files_top_level"] = 'На вышэйшы ўзровень';
$_lang["files_up_level"] = 'На адзін узровень вышэй';
$_lang["files_upload_copyfailed"] = 'Не ўдалося скапіраваць файл у каталог прызначэння - загрузка не атрымалася!';
$_lang["files_upload_error"] = 'Памылка загрузкі';
$_lang["files_upload_error0"] = 'Узнікла памылка падчас загрузкі файла.';
$_lang["files_upload_error1"] = 'Файл, які вы спрабуеце загрузіць, занадта вялікі.';
$_lang["files_upload_error2"] = 'Файл, які вы спрабуеце загрузіць, занадта вялікі.';
$_lang["files_upload_error3"] = 'Файл, які вы спрабуеце загрузіць, быў загружаны толькі часткова.';
$_lang["files_upload_error4"] = 'Вы павінны выбраць файл для загрузкі.';
$_lang["files_upload_error5"] = 'Узнікла памылка падчас загрузкі.';
$_lang["files_upload_inhibited_msg"] = '<b>Функцыя загрузкі забароненая</b> - пераканайцеся, што загрузкі дазволены і каталог даступны для запісу для PHP.';
$_lang["files_upload_ok"] = 'Файл паспяхова загружаны!';
$_lang["files_upload_summary"] = 'Загружана %1$s з %2$s файлаў.';
$_lang["files_upload_not_received"] = '%1$s файлаў не дайшлі да сервера: ён прымае не больш за %2$s файлаў за адну загрузку.';
$_lang["files_upload_zip_hint"] = 'Загрузіце іх яшчэ раз або спакуйце ў адзін ZIP-файл, загрузіце яго і распакуйце тут.';
$_lang["files_upload_progress"] = 'Загрузка файлаў %1$s-%2$s з %3$s...';
$_lang["files_upload_details"] = 'Загружаныя файлы';
$_lang["files_upload_file_skipped"] = 'Памер «%1$s» — %2$s, але файл можа быць не больш за %3$s: ён не загружаны.';
$_lang["files_upload_stopped"] = 'Загрузка спынілася (%1$s). Гэтыя файлы (%2$s) не загружаны: %3$s';
$_lang["files_upload_permissions_error"] = 'Магчымыя праблемы з дазволамі - каталог, у які вы хочаце загрузіць файл, павінен быць даступным для запісу вашым вэб-серверам.';
$_lang["files_uploadfile"] = 'Загрузіць файл';
$_lang["files_uploadfile_msg"] = 'Выберыце файл для загрузкі:';
$_lang["files_uploading"] = 'Загрузка <b>%s</b> у <b>%s/</b>';
$_lang["files_viewfile"] = 'Прагляд файла';

// modules
$_lang["module"] = 'Модуль';
$_lang["modules"] = 'Модулі';
$_lang["module_code"] = 'Код модуля (php)';
$_lang["module_config"] = 'Канфігурацыя модуля';
$_lang["module_desc"] = 'Апісанне';
$_lang["module_disabled"] = 'Модуль адключаны';
$_lang["module_edit_click_title"] = 'Націсніце тут, каб змяніць гэты модуль';
$_lang["module_exec_no_privileges"] = 'У вас недастаткова правоў для запуску гэтага модуля.';
$_lang["module_exec_not_found"] = 'Модуль з id %s не знойдзены.';
$_lang["module_exec_disabled"] = 'Гэты модуль адключаны і не можа быць запушчаны.';
$_lang["module_group_access_msg"] = 'Выберыце групы карыстальнікаў, якім дазволена выконваць гэты модуль з Менеджара кантэнту.';
$_lang["module_management"] = 'Кіраванне модулямі';
$_lang["module_management_msg"] = 'Выберыце модуль, які вы хочаце выканаць або змяніць. Каб запусціць модуль, націсніце на значок у сетцы. Каб змяніць модуль, націсніце на назву модуля.';
$_lang["module_msg"] = 'Дадаць/рэдагаваць модулі. Модуль - гэта набор элементаў (напрыклад, плагінаў, фрагментаў і г.д.).';
$_lang["module_name"] = 'Імя модуля';
$_lang["module_resource_msg"] = 'Дадаць або выдаліць элементы, ад якіх залежыць гэты модуль. Каб дадаць новы элемент, націсніце адну з кнопак дадання ніжэй.';
$_lang["module_resource_title"] = 'Залежнасці модуляў';
$_lang["module_title"] = 'Стварэнне/рэдагаванне модуля';
$_lang["module_viewdepend_msg"] = 'Прагляд прызначаных элементаў, ад якіх залежыць гэты модуль. Націсніце на кнопку «Залежнасці кіраўніка», каб змяніць залежнасці';

// elements
$_lang["element"] = 'Элемент';
$_lang["elements"] = 'Элементы';
$_lang["element_categories"] = 'Камбінаваны выгляд';
$_lang["elements_from_extensions"] = 'З пашырэнняў';
$_lang["element_filter_msg"] = 'Увядзіце тут, каб адфільтраваць спіс';
$_lang["element_management"] = 'Кіраванне элементамі';
$_lang["element_name"] = 'Назва элемента';
$_lang["element_selector_msg"] = 'Выберыце элемент(ы) са спісу ніжэй і націсніце кнопку «Уставіць».';
$_lang["element_selector_title"] = 'Выбар элемента';

// resource
$_lang["resource"] = 'Рэсурс';
$_lang["resource_alias"] = 'URL-псеўданім';
$_lang["resource_alias_help"] = 'Усталюйце псеўданім URL, каб зрабіць рэсурс даступным як http://example.com/weburl. Гэта працуе толькі пры ўключаных дружалюбных URL-адрасах у канфігурацыі сайта.';
$_lang["resource_content"] = 'Кантэнт рэсурсу';
$_lang["resource_description"] = 'Апісанне';
$_lang["resource_description_help"] = 'Увядзіце дадатковае апісанне гэтага рэсурсу.';
$_lang["resource_duplicate"] = 'Дублікат рэсурсу';
$_lang["resource_long_title_help"] = 'Увядзіце неабавязковую больш доўгую назву для вашага рэсурсу. Гэта можа выкарыстоўвацца для аўтаматычных тэгаў загалоўка рэсурсу для пошукавых сістэм і можа быць больш апісальным для вашага рэсурсу.';
$_lang["resource_metatag_help"] = 'Выберыце мета-тэгі або ключавыя словы, якія вы хочаце прызначыць гэтаму рэсурсу. Утрымлівайце клавішу CTRL, каб выбраць некалькі ключавых слоў або мета-тэгаў.';
$_lang["resource_opt_contentdispo"] = 'Размяшчэнне кантэнту';
$_lang["resource_opt_contentdispo_help"] = 'Выкарыстоўвайце гэта поле, каб вызначыць, як гэты рэсурс будзе апрацоўвацца вэб-браўзерам. Для загрузкі файлаў выберыце опцыю "Прылада".';
$_lang["resource_opt_emptycache"] = 'Ачысціць кэш';
$_lang["resource_opt_emptycache_help"] = 'Калі гэта поле адзначана, Evolution CMS ачысціць кэш пасля захавання рэсурсу. Гэта дазваляе абнавіць відаванні рэсурсаў.';
$_lang["resource_opt_folder"] = 'Кантэйнер';
$_lang["resource_opt_folder_help"] = 'Адзначце гэта, каб рэсурс дзейнічаў як кантэйнер для іншых рэсурсаў. Кантэйнер падобны на папку, але можа ўтрымліваць іншыя элементы.';
$_lang["resource_opt_menu_index"] = 'Індэкс меню';
$_lang["resource_opt_menu_index_help"] = 'Індэкс меню дазваляе кантраляваць сартаванне рэсурсаў у фрагментах меню. Вы таксама можаце выкарыстоўваць яго для іншых мэт.';
$_lang["resource_opt_menu_title"] = 'Загаловак меню';
$_lang["resource_opt_menu_title_help"] = 'Загаловак меню выкарыстоўваецца для адлюстравання кароткага загалоўка ў фрагментах меню або модулях.';
$_lang["resource_opt_published"] = 'Апублікавана';
$_lang["resource_opt_published_help"] = 'Адзначце гэта, каб рэсурс быў апублікаваны пасля захавання.';
$_lang["resource_opt_richtext"] = 'Фарматаваны тэкст';
$_lang["resource_opt_richtext_help"] = 'Зніміце гэты сцяг, калі вы хочаце выкарыстоўваць HTML-редактар для рэдагавання рэсурсаў. Гэта можа быць карысным для тэкставых фрагментаў з JavaScript-кодам або формамі.';
$_lang["resource_opt_show_menu"] = 'Паказаць у меню';
$_lang["resource_opt_show_menu_help"] = 'Выберыце гэта, каб паказаць рэсурс у вэб-меню.';
$_lang["resource_opt_trackvisit_help"] = 'Рэгіструйце наведванні гэтага рэсурсу кожным наведвальнікам.';
$_lang["resource_overview"] = 'Агляд рэсурсаў';
$_lang["resource_parent"] = 'Бацькоўскі рэсурс';
$_lang["resource_parent_help"] = 'Націсніце значок, каб выбраць бацькоўскі рэсурс для гэтага рэсурсу.';
$_lang["resource_permissions_error"] = 'Для гэтага рэсурсу патрэбныя дазволы. Калі ласка, патрабуйце дазволы ад адміністратара сайта.';
$_lang["resource_save_unconfirmed"] = 'Захаванне не пацверджана. Рэдактар будзе перазагружаны, каб паказаць захаваны стан.';
$_lang["resource_setting"] = 'Налады рэсурсу';
$_lang["resource_summary"] = 'Кароткі змест';
$_lang["resource_summary_help"] = 'Увядзіце кароткае апісанне ці змест гэтага рэсурсу.';
$_lang["resource_title"] = 'Назва';
$_lang["resource_title_help"] = 'Увядзіце імя або назву рэсурсу. Пазбягайце выкарыстання зваротнай касой рысы ў назве.';
$_lang["resource_to_be_moved"] = 'Рэсурс для перамяшчэння';
$_lang["resource_type"] = 'Тып рэсурсу';
$_lang["resource_type_message"] = 'Вэб-спасылкі спасылаюцца на рэсурсы ў Інтэрнэце, уключаючы іншыя рэсурсы Evolution CMS, знешнія старонкі, выявы або іншыя файлы ў Інтэрнэце. Вэб-спасылкі павінны мець тэкставы/HTML-тып Інтэрнэт-медыя і ўбудаванае размяшчэнне змесціва.';
$_lang["resource_type_weblink"] = 'Вэб-спасылка';
$_lang["resource_type_webpage"] = 'Вэб-старонка';
$_lang["resource_weblink_help"] = 'Увядзіце адрас аб\'екта, на які вы хочаце спасылацца па гэтай спасылцы. Вы таксама можаце выбраць рэсурс з дрэва сайта.';
$_lang["resources_in_container"] = 'Рэсурсы ў гэтым кантэйнеры';
$_lang["resources_in_container_no"] = 'Гэты кантэйнер не ўтрымлівае дачынных рэсурсаў.';

// role
$_lang["role"] = 'Роля';
$_lang["role_about"] = 'Прагляд старонкі "Аб"';
$_lang["role_actionok"] = 'Прагляд экрана выканання дзеяння';
$_lang["role_assets_images"] = 'Кіраванне актывамі/малюнкамі';
$_lang["role_assets_files"] = 'Кіраванне актывамі/файламі';
$_lang["role_bk_manager"] = 'Выкарыстоўвайце менеджэр рэзервовага капіравання';
$_lang["role_cache_refresh"] = 'Ачысціце кэш сайта';
$_lang["role_category_manager"] = 'Выкарыстоўвайце менеджэр катэгорый';
$_lang["role_change_password"] = 'Змяніць пароль';
$_lang["role_change_resourcetype"] = 'Змяніць тып рэсурсу';
$_lang["role_chunk_management"] = 'Кіраванне чанкамі';
$_lang["role_config_management"] = 'Кіраванне канфігурацыяй';
$_lang["role_content_management"] = 'Кіраванне кантэнтам';
$_lang["role_create_chunk"] = 'Стварыце новыя чанкі';
$_lang["role_create_doc"] = 'Стварыце новыя рэсурсы';
$_lang["role_create_plugin"] = 'Стварыце новыя плагіны';
$_lang["role_create_snippet"] = 'Стварыце новыя сніпеты';
$_lang["role_create_template"] = 'Стварэнне новых шаблонаў сайта';
$_lang["role_widget_online_info"] = 'Прагляд віджэта «Онлайн-карыстальнікі»';
$_lang["role_delete_chunk"] = 'Выдаліць чанкі';
$_lang["role_delete_doc"] = 'Выдаліць рэсурсы';
$_lang["role_delete_eventlog"] = 'Выдаліць журнал падзей';
$_lang["role_delete_module"] = 'Выдаліць модуль';
$_lang["role_delete_plugin"] = 'Выдаліць плагіны';
$_lang["role_delete_role"] = 'Выдаліць ролі';
$_lang["role_delete_snippet"] = 'Выдаліць сніпеты';
$_lang["role_delete_template"] = 'Выдаліць шаблоны';
$_lang["role_delete_user"] = 'Выдаліць карыстальнікаў';
$_lang["role_delete_web_user"] = 'Выдаліць вэб-карыстальнікаў';
$_lang["role_edit_chunk"] = 'Рэдагаваць чанкі';
$_lang["role_edit_doc"] = 'Рэдагаваць рэсурс';
$_lang["role_edit_doc_metatags"] = 'Рэдагаваць мета-тэгі і ключавыя словы рэсурсу';
$_lang["role_edit_module"] = 'Модуль рэдагавання';
$_lang["role_edit_plugin"] = 'Рэдагаваць плагін';
$_lang["role_edit_role"] = 'Рэдагаваць ролі';
$_lang["role_edit_settings"] = 'Змяніць налады сайта';
$_lang["role_security_settings"] = 'Змяніць налады бяспекі';
$_lang["role_edit_snippet"] = 'Рэдагаваць сніпеты';
$_lang["role_edit_template"] = 'Рэдагаваць шаблоны сайтаў';
$_lang["role_edit_user"] = 'Рэдагаваць карыстальнікаў';
$_lang["role_edit_web_user"] = 'Рэдагаваць вэб-карыстальнікаў';
$_lang["role_empty_trash"] = 'Назаўсёды ачысціць выдаленыя рэсурсы';
$_lang["role_errors"] = 'Прагляд дыялогу памылкі';
$_lang["role_eventlog_management"] = 'Кіраванне часопісам падзей';
$_lang["role_export_static"] = 'Экспарт статычнага HTML';
$_lang["role_file_management"] = 'Кіраванне файламі';
$_lang["role_file_manager"] = 'Выкарыстоўвайце файлавы менеджэр (поўны каранёвы доступ)';
$_lang["role_frames"] = 'Менеджэр запытаў кадраў';
$_lang["role_help"] = 'Прагляд старонкі даведкі';
$_lang["role_home"] = 'Уводная старонка менеджэра запытаў';
$_lang["role_import_static"] = 'Імпарт HTML';
$_lang["role_in_use_message"] = 'Гэтая роля ўсё яшчэ прызначана аднаму ці некалькім карыстальнікам. Перш чым яе выдаліць, прызначце гэтым карыстальнікам іншую ролю.';
$_lang["role_widget_recent_info"] = 'Прагляд віджэта «Нядаўна рэдагаваныя/створаныя рэсурсы»';
$_lang["role_list_module"] = 'Модуль спісу';
$_lang["role_manage_metatags"] = 'Кіруйце мета-тэгамі і ключавымі словамі сайта';
$_lang["role_management_msg"] = 'Выберыце ролю, якую хочаце змяніць.';
$_lang["role_management_title"] = 'Ролі';
$_lang["role_messages"] = 'Прагляд і адпраўка паведамленняў';
$_lang["role_module_management"] = 'Кіраванне модулямі';
$_lang["role_name"] = 'Імя ролі';
$_lang["role_new_module"] = 'Стварыце новы модуль';
$_lang["role_new_role"] = 'Стварыце новыя ролі';
$_lang["role_new_user"] = 'Стварэнне новых менеджэраў';
$_lang["role_new_web_user"] = 'Стварэнне новых вэб-карыстальнікаў';
$_lang["role_plugin_management"] = 'Кіраванне плагінамі';
$_lang["role_publish_doc"] = 'Апублікаваць рэсурсы';
$_lang["role_remove_locks"] = 'Зняць блакіроўкі';
$_lang["role_role_management"] = 'Ролі';
$_lang["role_run_module"] = 'Запусціць модуль';
$_lang["role_save_chunk"] = 'Захаваць чанкі';
$_lang["role_save_doc"] = 'Захаваць рэсурсы';
$_lang["role_save_module"] = 'Захаваць модуль';
$_lang["role_save_password"] = 'Захаваць пароль';
$_lang["role_save_plugin"] = 'Захаваць плагін';
$_lang["role_save_role"] = 'Захаваць ролі';
$_lang["role_save_snippet"] = 'Захаваць сніпеты';
$_lang["role_save_template"] = 'Захаваць шаблоны';
$_lang["role_save_user"] = 'Захаваць карыстальнікаў';
$_lang["role_save_web_user"] = 'Захаваць вэб-карыстальнікаў';
$_lang["role_snippet_management"] = 'Кіраванне сніпетамі';
$_lang["role_template_management"] = 'Кіраванне шаблонамі';
$_lang["role_title"] = 'Стварэнне/рэдагаванне ролі';
$_lang["role_udperms"] = 'Кіраванне дазволамі';
$_lang["role_user_management"] = 'Менеджэр кіравання карыстальнікамі';
$_lang["role_view_docdata"] = 'Прагляд даных рэсурсу';
$_lang["role_view_eventlog"] = 'Прагляд журнала падзей';
$_lang["role_view_logs"] = 'Прагляд сістэмных журналаў';
$_lang["role_view_unpublished"] = 'Прагляд неапублікаваных рэсурсаў';
$_lang["role_web_access_persmissions"] = 'Правы доступу да Інтэрнэту';
$_lang["role_web_user_management"] = 'Кіраванне вэб-карыстальнікамі';

// user
$_lang["user"] = 'Карыстальнік';
$_lang["users"] = 'Карыстальнікі';
$_lang["user_block"] = 'Заблакіраваны';
$_lang["user_blockedafter"] = 'Заблакіраваны пасля';
$_lang["user_blockeduntil"] = 'Заблакіраваны да';
$_lang["user_changeddata"] = 'Вашы дадзеныя былі зменены. Калі ласка, увайдзіце яшчэ раз.';
$_lang["user_country"] = 'Краіна';
$_lang["user_dob"] = 'Дата нараджэння';
$_lang["user_doesnt_exist"] = 'Карыстальнік не існуе';
$_lang["user_role_invalid"] = 'Выбраная роля не існуе. Абярыце іншую ролю і захавайце зноў.';
$_lang["user_edit_self_msg"] = '<b>Магчыма, вам спатрэбіцца выйсці і ўвайсці зноў пасля захавання, каб цалкам абнавіць інфармацыю.</b> Новыя паролі будуць адпраўлены на ваш адрас электроннай пошты або паказаны на экране.';
$_lang["user_email"] = 'Адрас электроннай пошты';
$_lang["user_failedlogincount"] = 'Няўдалыя ўваходы';
$_lang["user_fax"] = 'Факс';
$_lang["user_female"] = 'Жанчына';
$_lang["user_full_name"] = 'Поўнае імя';
$_lang["user_first_name"] = 'Імя';
$_lang["user_last_name"] = 'Прозвішча';
$_lang["user_middle_name"] = 'Імя па бацьку';
$_lang["user_gender"] = 'Пол';
$_lang["user_is_blocked"] = 'Гэты карыстальнік заблакіраваны!';
$_lang["user_logincount"] = 'Колькасць уваходаў';
$_lang["user_male"] = 'Мужчына';
$_lang["user_management_msg"] = 'Выберыце Content Manager для рэдагавання. Карыстальнікі Content Manager - гэта карыстальнікі, якім дазволена ўвайсці ў Content Manager.';
$_lang["user_management_title"] = 'Менеджэр карыстальнікаў';
$_lang["user_mobile"] = 'Нумар мабільнага тэлефона';
$_lang["user_phone"] = 'Нумар тэлефона';
$_lang["user_photo"] = 'Фота карыстальніка';
$_lang["user_photo_message"] = 'Увядзіце URL выявы для гэтага карыстальніка або выкарыстоўвайце кнопку "Устаўка" для выбару або загрузкі файла выявы на сервер.';
$_lang["user_prevlogin"] = 'Апошні ўваход';
$_lang["user_role"] = 'Роля карыстальніка';
$_lang["no_user_role"] = 'Няма ролі карыстальніка';
$_lang["user_state"] = 'Штат / Рэгіён';
$_lang["user_title"] = 'Стварэнне/рэдагаванне карыстальніка-менеджэра';
$_lang["user_upload_message"] = 'Калі вы не хочаце, каб гэты карыстальнік меў магчымасць загружаць любыя тыпы файлаў у гэтай катэгорыі, пераканайцеся, што опцыя «Выкарыстоўваць асноўныя параметры канфігурацыі» не пазначаная, і пакіньце поле пустым.';
$_lang["user_use_config"] = 'Выкарыстоўваць налады канфігурацыі сістэмы';
$_lang["user_verification"] = 'Карыстальнік правераны';
$_lang["user_zip"] = 'Паштовы індэкс';
$_lang["username"] = 'Імя карыстальніка';
$_lang["username_unique"] = 'Імя карыстальніка ўжо выкарыстоўваецца!';
$_lang["user_street"] = 'Вуліца, будынак, квартира';
$_lang["user_city"] = 'Горад';
$_lang["user_other"] = 'Іншае';

// add
$_lang["add"] = 'Дадаць';
$_lang["add_chunk"] = 'Дадаць Чанк';
$_lang["add_doc"] = 'Дадаць рэсурс';
$_lang["add_folder"] = 'Стварыць каталог';
$_lang["add_plugin"] = 'Дадаць плагін';
$_lang["add_resource"] = 'Новы рэсурс';
$_lang["add_snippet"] = 'Дадаць сніпет';
$_lang["add_tag"] = 'Дадаць тэг';
$_lang["add_template"] = 'Дадаць шаблон';
$_lang["add_tv"] = 'Дадаць TV';
$_lang["add_weblink"] = 'Новая вэб-спасылка';

// new
$_lang["new_category"] = 'Новая катэгорыя';
$_lang["new_file_permissions_message"] = 'Пры загрузцы новага файла ў Дыспетчар файлаў, Дыспетчар файлаў паспрабуе змяніць правы доступу да файла ў адпаведнасці з уведзенымі наладамі. Гэта можа не справацца ў некаторых сітуацыях, напрыклад, на серверах IIS, і ў такім выпадку вам дазволены трэба будзе змяніць дазволы ўручную.';
$_lang["new_file_permissions_title"] = 'Новыя дазволы на файлы';
$_lang["new_folder_permissions_message"] = 'Пры стварэнні новага каталога ў Дыспетчары файлаў, Дыспетчар файлаў паспрабуе змяніць правы доступу да каталога ў адпаведнасці з уведзенымі наладамі. Гэта можа не справацца ў некаторых сітуацыях, напрыклад, на серверах IIS, і ў такім выпадку вам дазволены трэба будзе змяніць дазволы ўручную.';
$_lang["new_folder_permissions_title"] = 'Новыя дазволы на каталогі';
$_lang["new_permission"] = 'Новы дазвол';
$_lang["new_htmlsnippet"] = 'Новы Чанк HTML';
$_lang["new_keyword"] = 'Дадаць новае ключавое слова:';
$_lang["new_module"] = 'Новы модуль';
$_lang["new_parent"] = 'Новы бацькоўскі рэсурс';
$_lang["new_plugin"] = 'Новы плагін';
$_lang["new_role"] = 'Новая роля';
$_lang["new_snippet"] = 'Новы сніпет';
$_lang["new_template"] = 'Новы шаблон';
$_lang["new_tmplvars"] = 'Новыя зменныя шаблона';
$_lang["new_user"] = 'Новы менеджэр-карыстальнік';
$_lang["new_web_user"] = 'Новы карыстальнік';
$_lang["new_resource"] = 'Новы рэсурс';

// manage
$_lang["manage_categories"] = 'Кіраванне катэгорыямі';
$_lang["manage_depends"] = 'Кіраванне залежнасцямі';
$_lang["manage_files"] = 'Кіраванне файламі';
$_lang["manage_htmlsnippets"] = 'Кіраванне Чанкамі HTML';
$_lang["manage_metatags"] = 'Кіраванне мета-тэгамі і ключавымі словамі';
$_lang["manage_modules"] = 'Кіраванне модулямі';
$_lang["manage_plugins"] = 'Кіраванне плагінамі';
$_lang["manage_snippets"] = 'Кіраванне сніпетамі';
$_lang["manage_templates"] = 'Кіраванне шаблонамі';
$_lang["manage_documents"] = 'Кіраванне дакументамі';
$_lang["manage_permission"] = 'Кіраванне дазволамі';

// move
$_lang["move"] = 'Перамясціць';
$_lang["move_resource"] = 'Перамясціць рэсурс';
$_lang["move_resource_message"] = 'Перамясціце рэсурс і ўсе яго даччыныя элементы, выбраўшы новага бацькоўскага элемента ў дрэве сайта. Калі вы вылучыце рэсурс, які яшчэ не з\'яўляецца кантэйнерам, ён будзе зменены ў кантэйнер. Калі ласка, націсніце на новага бацькоўскага элемента ў дрэве сайта.';
$_lang["move_resource_new_parent"] = 'Выберыце новага бацькоўскага элемента ў дрэве сайта.';
$_lang["move_resource_title"] = 'Перамясціць рэсурс';

$_lang["access_permissions"] = 'Правы доступу';
$_lang["access_permission_denied"] = 'У вас недастаткова правоў для доступу да гэтага рэсурсу.';
$_lang["access_permission_parent_denied"] = 'У вас недастаткова правоў для стварэння або перамяшчэння сюды рэсурсаў! Выберыце іншае месца.';
$_lang["access_permissions_add_resource_group"] = 'Стварыце новую групу рэсурсаў';
$_lang["access_permissions_add_user_group"] = 'Стварыце новую групу карыстальнікаў';
$_lang["access_permissions_docs_message"] = 'Выберыце, да якіх груп рэсурсаў павінен належаць гэты рэсурс';
$_lang["access_permissions_group_link"] = 'Стварыце новую спасылку на групу';
$_lang["access_permissions_introtext"] = 'Кіруйце групамі карыстальнікаў і групамі рэсурсаў, якія выкарыстоўваюцца для дазволаў доступу. Каб дадаць карыстальніка ў групу карыстальнікаў, адрэдагуйце яго профіль і выберыце патрэбныя групы. Каб дадаць рэсурс у групу рэсурсаў, адрэдагуйце рэсурс і выберыце групы, да якіх ён павінен належаць.';
$_lang["access_permissions_link_to_group"] = 'У групу рэсурсаў';
$_lang["access_permissions_context"] = 'У кантэксце';
$_lang["access_permissions_link_user_group"] = 'Спасылка на групу карыстальнікаў';
$_lang["access_permissions_links"] = 'Спасылкі на карыстальнікаў/групы рэсурсаў';
$_lang["access_permissions_links_tab"] = 'Укажыце, якім групам карыстальнікаў дазволена кіраваць або ствараць элементы ў групах рэсурсаў. Каб звязаць групу рэсурсаў з групай карыстальнікаў, выберыце адпаведныя групы з выпадальнага спісу і націсніце «Адправіць». Каб выдаліць спасылку для канкрэтнай групы, націсніце «Выдаліць». Гэта неадкладна выдаліць спасылку.';
$_lang["access_permissions_no_resources_in_group"] = 'Няма рэсурсаў у гэтай групе.';
$_lang["access_permissions_no_users_in_group"] = 'У групе карыстальнікаў няма карыстальнікаў.';
$_lang["access_permissions_off"] = '<span class="warning">Правы доступу не ўключаныя.</span> Гэта значыць, што любыя змены тут не будуць мець эфекту, пакуль правы доступу не будуць уключаныя ў наладах вашага сайту.';
$_lang["access_permissions_resource_groups"] = 'Групы рэсурсаў';
$_lang["access_permissions_resources_in_group"] = '<b>Рэсурсы ў групе:</b>';
$_lang["access_permissions_resources_tab"] = 'Праглядзіце створаныя групы рэсурсаў. Таксама вы можаце ствараць новыя групы, змяняць іх назвы, выдаляць групы і бачыць, якія рэсурсы ўваходзяць у розныя групы (навядзіце курсор на ідэнтыфікатар рэсурсу, каб убачыць яго назву). Каб дадаць рэсурс у групу або выдаліць рэсурс з групы, адрэдагуйце рэсурс непасрэдна.';
$_lang["access_permissions_user_toggle"] = 'Пераключыць правы доступу карыстальніка';
$_lang["access_permissions_user_groups"] = 'Групы карыстальнікаў';
$_lang["access_permissions_user_message"] = 'Выберыце, да якіх груп карыстальнікаў павінен належаць гэты карыстальнік:';
$_lang["access_permissions_user_group_locked"] = 'Групы, паказаныя шэрым, знаходзяцца па-за вашым уласным сяброўствам. Змяніць іх можа толькі адміністратар або менеджэр з дазволам "Кіраванне дакументамі і групамі карыстальнікаў", таму тут яны даступныя толькі для чытання.';
$_lang["access_permissions_users_in_group"] = 'Карыстальнікі ў групе:';
$_lang["access_permissions_users_tab"] = 'Прагляд створаных груп карыстальнікаў. Таксама вы можаце ствараць новыя групы, змяняць іх назвы, выдаляць групы і бачыць, якія карыстальнікі ўваходзяць у розныя групы. Каб дадаць новага карыстальніка ў групу або выдаліць карыстальніка з групы, адрэдагуйце карыстальніка непасрэдна. Адміністратары (карыстальнікі з роляй ID 1) заўсёды маюць доступ да ўсіх рэсурсаў, таму іх не трэба дадаваць у якія-небудзь групы.';

$_lang["users_list"] = 'Спіс карыстальнікаў';
$_lang["documents_list"] = 'Спіс рэсурсаў';

$_lang["account_email"] = 'Адрас электроннай пошты уліковага запісу';
$_lang["actioncomplete"] = '<b>Дзеянне завершана паспяхова!</b><br /> - Калі ласка, пачакайце, пакуль Evolution CMS ачысціцца.';
$_lang["activity_message"] = 'Гэты спіс паказвае апошнія рэсурсы, якія вы стварылі або рэдагавалі:';
$_lang["activity_title"] = 'Нядаўна рэдагаваныя/створаныя рэсурсы';

$_lang["administrator_role_message"] = 'Гэтую ролю нельга рэдагаваць або выдаляць.';
$_lang["administrators"] = 'Адміністратары';
$_lang["after_saving"] = 'Пасля захавання';
$_lang["alert_delete_self"] = 'Вы не можаце выдаліць самога сябе!';
$_lang["alias"] = 'URL-псеўданім';
$_lang["all_doc_groups"] = 'Усе групы рэсурсаў (публічныя)';
$_lang["all_events"] = 'Усе падзеі';
$_lang["all_usr_groups"] = 'Усе групы карыстальнікаў (публічныя)';
$_lang["allow_mgr_access"] = 'Дазвол на доступ да інтэрфейсу менеджэра';
$_lang["allow_mgr_access_message"] = 'Выберыце гэты параметр, каб уключыць або адключыць доступ да інтэрфейсу менеджэра. <b>УВАГА: калі гэты параметр ўстаноўлены на "не", карыстальнік будзе перанакіраваны на вэб-старонку "Стартавая старонка" або "Пачатак сайта"</b>.';
$_lang["already_deleted"] = 'ўжо быў выдалены.';
$_lang["attachment"] = 'Прыкладанне';
$_lang["author_infos"] = 'Звесткі аб аўтары';
$_lang["automatic_alias_message"] = 'Выберыце «так», каб сістэма аўтаматычна стварала URL-псеўданім на аснове назвы старонкі рэсурсу пры захаванні.';
$_lang["automatic_alias_title"] = 'Аўтаматычна ствараць URL-псеўданім';
$_lang["backup"] = 'Рэзервовае капіраванне';
$_lang["bk_manager"] = 'Менеджэр рэзервовага капіравання';
$_lang["block_message"] = 'Гэты карыстальнік будзе заблакаваны пасля захавання дадзеных карыстальніка!';
$_lang["blocked_minutes_message"] = 'Увядзіце колькасць хвілін, на працягу якіх карыстальнік будзе заблакаваны, калі ён дасягне максімальнай колькасці няўдалых спроб уваходу. Увядзіце толькі лічбы (без коскі, прабелаў і г.д.)';
$_lang["blocked_minutes_title"] = 'Заблакаваныя хвіліны';
$_lang["pwd_repair_minutes_title"] = 'Час жыцця спасылкі аднаўлення пароля';
$_lang["pwd_repair_minutes_message"] = 'Колькі хвілін спасылка для аднаўлення пароля застаецца дзейснай пасля адпраўкі. Увядзіце 0, каб спасылкі не мелі тэрміну дзеяння. Калі ласка, увядзіце гэта значэнне як лік (без коскаў, прабелаў і г.д.)';
$_lang["forgot_password_email_valid_until"] = 'Спасылка аднаразовая і дзейсная да :datetime.';
$_lang["forgot_password_email_valid_unlimited"] = 'Спасылка аднаразовая і не мае тэрміну дзеяння.';
$_lang["two_factor_title"] = 'Двухфактарная аўтэнтыфікацыя';
$_lang["two_factor_off"] = 'Адключана';
$_lang["two_factor_email"] = 'Код па электроннай пошце';
$_lang["two_factor_totp"] = 'Праграма-аўтэнтыфікатар (TOTP)';
$_lang["two_factor_method_message"] = 'Што карыстальнікі павінны ўказаць пасля пароля ў інтэрфейсе менеджэра і на сайце. Для асобнага карыстальніка можна задаць іншае значэнне ў форме карыстальніка. Метад можна ўключыць для ўсіх толькі пасля таго, як вы наладзіце яго для ўласнага ўліковага запісу.';
$_lang["two_factor_own_page"] = 'Наладзіць мой уліковы запіс';
$_lang["two_factor_confirm_first"] = 'Метад двухфактарнай аўтэнтыфікацыі не зменены. Спачатку наладзьце яго для ўласнага ўліковага запісу, каб непрацуючы метад не заблакіраваў доступ усім.';
$_lang["two_factor_unavailable"] = 'недаступна';
$_lang["two_factor_site_setting"] = 'Як у наладах сістэмы';
$_lang["two_factor_override_message"] = 'Замяняе наладу сістэмы для гэтага карыстальніка.';
$_lang["two_factor_reset"] = 'Скінуць тое, што наладзіў карыстальнік: :methods; нявыкарыстаныя коды аднаўлення: :count';
$_lang["two_factor_code"] = 'Код';
$_lang["two_factor_confirm"] = 'Пацвердзіць';
$_lang["two_factor_continue"] = 'Працягнуць';
$_lang["two_factor_back"] = 'Назад';
$_lang["two_factor_resend"] = 'Адправіць код яшчэ раз';
$_lang["two_factor_required"] = 'Каб завяршыць уваход, увядзіце код другога кроку.';
$_lang["two_factor_setup_required"] = 'Спачатку трэба наладзіць двухфактарную аўтэнтыфікацыю. Каб зрабіць гэта, увайдзіце праз браўзер.';
$_lang["two_factor_setup_intro"] = 'Для вашага ўліковага запісу патрэбны другі крок уваходу. Наладзьце яго, каб працягнуць.';
$_lang["two_factor_wrong_code"] = 'Код няправільны або больш не дзейнічае.';
$_lang["two_factor_expired"] = 'Гэты ўваход больш не дзейнічае. Калі ласка, увайдзіце зноў.';
$_lang["two_factor_key_lost"] = 'Немагчыма прачытаць даныя двухфактарнай аўтэнтыфікацыі. Калі ласка, звярніцеся да адміністратара.';
$_lang["two_factor_totp_scan"] = 'Адскануйце гэты QR-код праграмай-аўтэнтыфікатарам:';
$_lang["two_factor_totp_manual"] = 'Або ўвядзіце гэты ключ у праграме:';
$_lang["two_factor_totp_enter"] = 'Затым увядзіце 6-значны код, які паказвае праграма.';
$_lang["two_factor_totp_hint"] = 'Увядзіце 6-значны код, які паказвае ваша праграма-аўтэнтыфікатар.';
$_lang["two_factor_email_hint"] = 'Код адпраўлены на адрас :email.';
$_lang["two_factor_email_failed"] = 'Не ўдалося адправіць код па электроннай пошце. Калі ласка, звярніцеся да адміністратара.';
$_lang["two_factor_mail_subject"] = 'Код уваходу для :site';
$_lang["two_factor_mail_intro"] = 'Нехта ўваходзіць на :site як :user. Калі гэта вы, увядзіце гэты код:';
$_lang["two_factor_mail_outro"] = 'Код можна выкарыстаць адзін раз, ён дзейнічае :minutes хв. Калі гэта не вы, ваш пароль ведае нехта іншы: змяніце яго.';
$_lang["two_factor_recovery_use"] = 'Выкарыстаць код аднаўлення';
$_lang["two_factor_recovery_code"] = 'Код аднаўлення';
$_lang["two_factor_codes"] = 'Коды аднаўлення';
$_lang["two_factor_codes_message"] = 'Захавайце гэтыя коды зараз: яны паказваюцца толькі адзін раз. Кожны з іх адзін раз замяняе другі крок уваходу, напрыклад, калі вы страцілі тэлефон.';
$_lang["two_factor_codes_download"] = 'Спампаваць як файл';
$_lang["two_factor_codes_left"] = 'Нявыкарыстаныя коды аднаўлення: :count';
$_lang["two_factor_codes_new"] = 'Стварыць новыя коды аднаўлення';
$_lang["two_factor_status_on"] = 'Вы ўваходзіце з другім крокам: :method.';
$_lang["two_factor_status_policy"] = 'Гэтага патрабуе адміністратар.';
$_lang["two_factor_status_off"] = 'Вы ўваходзіце толькі з паролем. Наладзьце метад, каб абараніць свой уліковы запіс.';
$_lang["two_factor_active"] = 'Выкарыстоўваецца.';
$_lang["two_factor_confirmed"] = 'Наладжана';
$_lang["two_factor_not_confirmed"] = 'Не наладжана';
$_lang["two_factor_setup"] = 'Наладзіць';
$_lang["two_factor_setup_again"] = 'Наладзіць зноў';
$_lang["two_factor_use"] = 'Выкарыстоўваць';
$_lang["two_factor_turn_off"] = 'Адключыць';
$_lang["two_factor_unlock_message"] = 'Каб нешта змяніць тут, спачатку прайдзіце другі крок.';
$_lang["two_factor_unlock"] = 'Прайсці другі крок';
$_lang["cache_files_deleted"] = 'На наступныя файлы было наладжана выдаленне:';
$_lang["cancel"] = 'Скасаваць';
$_lang["captcha_code"] = 'Код CAPTCHA';
$_lang["captcha_message"] = 'Уключыце гэта, каб паляпшыць бяспеку, патрабуючы ад карыстальнікаў уводу кода, які не чытаецца машынамі.';
$_lang["captcha_title"] = 'Выкарыстоўвайце CAPTCHA коды';
$_lang["captcha_words_default"] = 'EVO,Access,Better,BitCode,Chunk,Cache,Desc,Design,Excell,Enjoy,URLs,TechView,Gerald,Griff,Humphrey,Holiday,Intel,Integration,Joystick,Join(),Oscope,Genetic,Light,Likeness,Marit,Maaike,Niche,Netherlands,Ordinance,Oscillo,Parser,Phusion,Query,Question,Regalia,Righteous,Snippet,Sentinel,Template,Thespian,Unity,Enterprise,Verily,Tattoo,Veri,Website,WideWeb,Yap,Yellow,Зебра,зігота';
$_lang["captcha_words_message"] = 'Увядзіце спіс CAPTCHA словаў для выкарыстання. Раздзяляйце словы коскамі. Максімальная даўжыня гэтага поля - 255 знакаў.';
$_lang["captcha_words_title"] = 'CAPTCHA словы';

$_lang["cfg_base_path"] = 'EVO_BASE_PATH';
$_lang["cfg_base_url"] = 'EVO_BASE_URL';
$_lang["cfg_manager_path"] = 'EVO_MANAGER_PATH';
$_lang["cfg_manager_url"] = 'EVO_MANAGER_URL';
$_lang["cfg_site_url"] = 'EVO_SITE_URL';

$_lang["change_name"] = 'Змяніць імя карыстальніка';
$_lang["change_password"] = 'Змяніць пароль';
$_lang["change_password_confirm"] = 'Пацвердзіце пароль';
$_lang["change_password_message"] = 'Калі ласка, увядзіце новы пароль, а затым увядзіце яго яшчэ раз для пацверджання. Ваш пароль павінен быць не менш за 6 сімвалаў.';
$_lang["change_password_new"] = 'Новы пароль';
$_lang["charset_message"] = 'Выберыце кодавку для сімвалаў па змаўчанні для сістэмнай зменнай [(evo_charset)]. Гэта не ўплывае на кіраванне.';
$_lang["charset_title"] = 'Кодавка сімвалаў';

$_lang["cleaningup"] = 'Ачысціць';
$_lang["clean_uploaded_filename"] = 'Транслітарацыя імёнаў файлаў пры загрузцы';
$_lang["clean_uploaded_filename_message"] = 'Адключэнне налад па змаўчанні ці адрасаванне файлаў для адключэння спецыяльных сімвалаў з імёнаў файлаў, захоўваючы крапку сімвалаў.';
$_lang["clear_log"] = 'Ачысціць журнал';
$_lang["click_to_context"] = 'Націсніце, каб атрымаць доступ да кантэкстнага меню';
$_lang["click_to_edit_title"] = 'Націсніце тут, каб рэдагаваць гэты запіс';
$_lang["click_to_view_details"] = 'Націсніце тут, каб праглядзець падрабязную інфармацыю';
$_lang["close"] = 'Закрыць';
$_lang["code"] = 'Код';
$_lang["collapse_tree"] = 'Згарнуць дрэва сайта';
$_lang["comment"] = 'Каментар';

$_lang["configcheck_admin"] = 'Калі ласка, звярніцеся да сістэмнага адміністратара і паведаміце яму аб гэтым паведамленні!';
$_lang["configcheck_cache"] = 'Каталог кэшу недаступны для запісу';
$_lang["configcheck_cache_msg"] = 'Evolution CMS не можа запісваць у каталог кэшу. Evolution CMS будзе працаваць як звычайна, але кэшаванне будзе адключана. Каб вырашыць гэтую праблему, зрабіце каталог /_cache/ даступным для запісу.';
$_lang["configcheck_configinc"] = 'Файл канфігурацыі ўсё яшчэ даступны для запісу';
$_lang["configcheck_configinc_msg"] = 'Цяжкасць вашага сайта і ўсіх звязаных з ім элементаў можа зросць, калі няслухняныя людзі атрымаюць доступ да вашага канфігурацыйнага файла (/[+MGR_DIR+]/includes/config.inc.php). Калі ласка, зрабіце гэты файл толькі для чытання!';
$_lang["configcheck_default_msg"] = 'Знойдзена невызначанае папярэджанне. Дзіўна.';
$_lang["configcheck_errorpage_unavailable"] = 'Старонка памылак вашага сайта недаступная.';
$_lang["configcheck_errorpage_unavailable_msg"] = 'Гэта азначае, што ваша старонка памылак недаступная для звычайных вэб-серфераў або не існуе. Гэта можа прывесці да рэкурсіўнага цыклу і памылак у часопісах вашага сайта. Пераканайцеся, што старонка даступная для ўсіх вэб-карыстальнікаў.';
$_lang["configcheck_errorpage_unpublished"] = 'Старонка памылак вашага сайта не апублікаваная або не існуе.';
$_lang["configcheck_errorpage_unpublished_msg"] = 'Гэта азначае, што ваша старонка памылак недаступная для шырокай грамадскасці. Апублікуйце старонку або пераканайцеся, што яна прызначана ў вашым дрэве сайта ў меню Інструменты > Канфігурацыя.';
$_lang["configcheck_filemanager_path"] = 'Бягучы <a href="index.php?a=17&amp;tab=4">шлях да дыспетчара файлаў</a> здаецца няправільным.';
$_lang["configcheck_filemanager_path_msg"] = 'Гэта можа адбыцца, напрыклад, пры перамяшчэнні ўстаноўкі ў іншы каталог або сервер. Праверце і абнавіце налады Evolution CMS.';
$_lang["configcheck_hide_warning"] = '<a href="javascript:hideConfigCheckWarning(\'%s\');"><em>Не паказваць гэта зноў.</em></a>';
$_lang["configcheck_images"] = 'Каталог малюнкаў недаступны для запісу';
$_lang["configcheck_images_msg"] = 'Каталог малюнкаў недаступны для запісу або не існуе. Гэта азначае, што функцыі менеджэра малюнкаў у рэдактары будуць недаступныя!';
$_lang["configcheck_installer"] = 'Праграма ўстаноўкі ўсё яшчэ прысутняя';
$_lang["configcheck_installer_msg"] = 'Каталог /install змяшчае праграму ўстаноўкі Evolution CMS. Гэта можа вызначыць магчымасць для нясанкцыянаваных карыстальнікаў запусціць праграму ўстаноўкі. Радзім абавязкова выдаліць гэты каталог.';
$_lang["configcheck_lang_difference"] = 'Няправільная колькасць запісаў у моўным файле';
$_lang["configcheck_lang_difference_msg"] = 'Выбраная мова мае іншую колькасць запісаў, чым мова па змаўчанні. Гэта можа патрабаваць абнаўлення моўнага файла.';
$_lang["configcheck_notok"] = 'Адзін або некалькі элементаў канфігурацыі не працуюць належным чынам:';
$_lang["configcheck_ok"] = 'Праверка прайшла паспяхова - папярэджанняў няма.';
$_lang["configcheck_php_gdzip"] = 'Абагуленні GD і/ці Zip PHP не знойдзены';
$_lang["configcheck_php_gdzip_msg"] = 'Evolution CMS патрабуе пашырэнні GD і Zip для PHP для поўнага выкарыстання сваіх магчымасцяў, такіх як менеджар файліў, рэдактар малюнкаў або Captcha для ўваходу.';
$_lang["configcheck_rb_base_dir"] = 'Бягучы <a href="/[+MGR_DIR+]/?a=17&amp;tab=5">базавы шлях да файла</a> здаецца няправільным.';
$_lang["configcheck_rb_base_dir_msg"] = 'Гэта можа адбыцца, напрыклад, пры перамяшчэнні ўстаноўкі ў іншы каталог або сервер. Праверце і абнавіце налады Evolution CMS.';
$_lang["configcheck_register_globals"] = 'register_globals ўключаны ў файле канфігурацыі php.ini';
$_lang["configcheck_register_globals_msg"] = 'Гэта змяншае бяспеку сайта, а таксама можа паўзаваць праграмным сродкам. Канфігурацыю php.ini павінны наладжваць адпаведным чынам.';
$_lang["configcheck_title"] = 'Праверка канфігурацыі Evolution CMS';

$_lang["configcheck_templateswitcher_present"] = 'Выяўлен плагін TemplateSwitcher';
$_lang["configcheck_templateswitcher_present_delete"] = '<a href="javascript:deleteTemplateSwitcher();">Выдаліць TemplateSwitcher</a>';
$_lang["configcheck_templateswitcher_present_disable"] = '<a href="javascript:disableTemplateSwitcher();">Адключыць TemplateSwitcher</a>';
$_lang["configcheck_templateswitcher_present_msg"] = 'Устаноўлена, што плагін TemplateSwitcher выклікае праблемы з кэшаваннем і прадукцыйнасцю, і яго варта выкарыстоўваць толькі з той функцыянальнасцю, якая патрабуецца на вашым сайце.';
$_lang["configcheck_unauthorizedpage_unavailable"] = 'Несанкцыянаваная старонка вашага сайта не апублікаваная або не існуе.';
$_lang["configcheck_unauthorizedpage_unavailable_msg"] = 'Гэта азначае, што ваша несанкцыянаваная старонка недаступная звычайным вэб-серферам або не існуе. Гэта можа прывесці да стану рэкурсіўнага цыклу і шматлікіх памылак у часопісах вашага сайта. Пераканайцеся, што да старонкі не прызначаныя групы вэб-карыстальнікаў.';
$_lang["configcheck_unauthorizedpage_unpublished"] = 'Старонка «Несанкцыянаваная», вызначаная ў параметрах канфігурацыі сайта, не публікуецца.';
$_lang["configcheck_unauthorizedpage_unpublished_msg"] = 'Гэта азначае, што ваша несанкцыянаваная старонка недаступная для шырокай грамадскасці. Апублікуйце старонку або пераканайцеся, што яна прызначана існуючаму рэсурсу ў вашым дрэве сайта ў меню Інструменты > Канфігурацыя.';
$_lang["configcheck_htaccess_rules"] = 'Папярэджанне бяспекі: файл .htaccess састарэў';
$_lang["configcheck_htaccess_rules_msg"] = 'У файле <strong>.htaccess</strong> гэтага сайта няма правіл бяспекі бягучага выпуску, а абнаўленні ніколі не змяняюць гэты файл. Прыватныя файлы, рэзервовыя копіі або PHP-файлы ў assets могуць быць даступныя. Параўнайце яго з <strong>ht.access</strong> гэтага выпуску і дадайце правілы, якіх не хапае.';
$_lang["configcheck_validate_referer"] = 'Папярэджанне бяспекі: праверка загалоўка HTTP';
$_lang["configcheck_validate_referer_msg"] = 'Параметр канфігурацыі <strong>Праверыць загалоўкі HTTP_REFERER выключана?</strong> Мы рэкамендуем уключыць яго. <a href="index.php?a=17">Перайдзіце да параметраў канфігурацыі</a>';
$_lang["configcheck_warning"] = 'Папярэджанне канфігурацыі:';
$_lang["configcheck_what"] = 'Што гэта значыць?';

$_lang["safe_mode_warning"] = 'Уключаны бяспечны рэжым. Функцыянасць мэнэджара абмежаваная.';

$_lang["confirm_block"] = 'Вы ўпэўнены, што хочаце заблакіраваць гэтага карыстальніка?';
$_lang["confirm_delete_category"] = 'Вы ўпэўнены, што хочаце выдаліць гэту катэгорыю?';
$_lang["confirm_delete_eventlog"] = 'Вы ўпэўнены, што хочаце выдаліць гэты журнал падзей?';
$_lang["confirm_delete_file"] = 'Вы ўпэўнены, што жадаеце выдаліць файл?\in\Гэта можа перашкодзіць правільнай працы вашага сайта! Выдаліце ​​гэты файл, толькі калі вы дакладна ведаеце, што тое, што вы робіце, нічога не парушыць.';
$_lang["confirm_delete_group"] = 'Вы ўпэўнены, што хочаце выдаліць гэту групу?';
$_lang["confirm_delete_htmlsnippet"] = 'Вы ўпэўнены, што хочаце выдаліць гэты чанк?';
$_lang["confirm_delete_keywords"] = 'Вы ўпэўнены, што хочаце выдаліць гэтыя ключавыя словы?';
$_lang["confirm_delete_module"] = 'Вы ўпэўнены, што хочаце выдаліць гэты модуль?';
$_lang["confirm_delete_plugin"] = 'Вы ўпэўнены, што хочаце выдаліць гэты плагін?';
$_lang["confirm_delete_record"] = 'Вы ўпэўнены, што жадаеце выдаліць выбраны запіс(ы)?';
$_lang["confirm_delete_resource"] = 'Вы ўпэўнены, што хочаце выдаліць гэты рэсурс?\nУсе даччыныя рэсурсы таксама будуць выдалены.';
$_lang["confirm_delete_role"] = 'Вы ўпэўнены, што хочаце выдаліць гэту ролю?';
$_lang["confirm_delete_snippet"] = 'Вы ўпэўнены, што хочаце выдаліць гэты фрагмент?';
$_lang["confirm_delete_tags"] = 'Вы ўпэўнены, што хочаце выдаліць выбраныя метатэгі?';
$_lang["confirm_delete_template"] = 'Вы ўпэўнены, што хочаце выдаліць гэты шаблон?';
$_lang["confirm_delete_tmplvars"] = 'Вы ўпэўнены, што хочаце выдаліць гэту зменную шаблона і ўсе захаваныя значэнні?';
$_lang["confirm_delete_user"] = 'Вы ўпэўнены, што хочаце выдаліць гэтага карыстальніка?';

$_lang["delete_yourself"] = 'Вы не можаце выдаліць самі сябе';
$_lang["delete_last_admin"] = 'Вы не можаце выдаліць апошняга адміністратара';
$_lang["admin_account_protected"] = 'Уліковы запіс адміністратара можа змяніць або выдаліць толькі адміністратар';
$_lang["confirm_delete_permission"] = 'Вы ўпэўнены, што жадаеце выдаліць гэты дазвол?';
$_lang["confirm_duplicate_record"] = 'Вы ўпэўнены, што жадаеце стварыць копію гэтага запісу?';
$_lang["confirm_empty_trash"] = 'Ці жадаеце вы назаўжды выдаліць УСЕ выдаленыя рэсурсы?\n\nПрацягнуць?';
$_lang["confirm_load_depends"] = 'Вы ўпэўнены, што жадаеце загрузіць экран управлення залежнасцямі без захавання вашых змен?';
$_lang["confirm_name_change"] = 'Змена імя карыстальніка можа паўплываць на іншыя прыкладанні, звязаныя з Content Manager.\in\Вы ўпэўнены, што жадаеце змяніць гэта імя карыстальніка?';
$_lang["confirm_publish"] = '\n\nПублікацыя гэтага рэсурсу зараз прывядзе да выдалення любых усталяваных дат (не)публікацыі. Калі вы жадаеце ўсталяваць або захаваць даты публікацыі або адмены публікацыі, калі ласка, абярыце \"рэдагаваць\" рэсурс.\n\nПрацягваць?';
$_lang["confirm_remove_locks"] = 'Карыстальнікі часам зачыняюць браўзер падчас рэдагавання рэсурсаў, шаблонаў, фрагментаў або аналізатараў, магчыма, пакідаючы элемент, які яны рэдагавалі, у заблакіраваным стане. Пры націсканні \"OK\" вы можаце зняць УСЕ блакіроўкі, якія зараз знаходзяцца на месцы.\n\nПрацягваць?';
$_lang["confirm_reset_sort_order"] = 'Вы ўпэўнены, што жадаеце скінуць "парадак/індэкс" усіх пералічаных элементаў да 0?';
$_lang["confirm_resource_duplicate"] = 'Вы ўпэўнены, што жадаеце стварыць копію гэтага рэсурсу? Любы элемент(ы), які ён змяшчае, таксама будзе прадубліраваны.';
$_lang["confirm_setting_language_change"] = 'Вы змянілі значэнне па змаўчанні і страцілі змены. Працягваць?';
$_lang["confirm_unblock"] = 'Вы ўпэўнены, што жадаеце разблакаваць гэтага карыстальніка?';
$_lang["confirm_undelete"] = '\n\nЛюбыя даччыныя рэсурсы, выдаленыя адначасова з гэтым рэсурсам, таксама будуць выдалены, але даччыныя рэсурсы, выдаленыя раней, усё роўна будуць выдалены.';
$_lang["confirm_unpublish"] = '\n\nАдмена публікацыі гэтага рэсурсу прывядзе да выдалення любых устаноўленых дат (адмены)публікацыі. Калі вы жадаеце ўсталяваць або захаваць даты публікацыі або адмены публікацыі, калі ласка, абярыце \"рэдагаваць\" рэсурс.\n\nПрацягваць?';
$_lang["confirm_unzip_file"] = 'Вы ўпэўнены, што жадаеце распакаваць гэты файл?\in\Існуючыя файлы будуць перазапісаны.';

$_lang["could_not_find_user"] = 'Не ўдалося знайсці карыстальніка';

$_lang["create_folder_here"] = 'Стварыць тут катэгорыю';
$_lang["create_resource_here"] = 'Стварыць тут рэсурс';
$_lang["create_resource_title"] = 'Стварыць рэсурс';
$_lang["create_weblink_here"] = 'Стварыць тут спасылку на сайт';
$_lang["createdon"] = 'Дата стварэння';
$_lang["create_new"] = 'Стварыць новы';

$_lang["credits"] = 'Крэдыты';
$_lang["credits_shouts_msg"] = '<p>Evolution CMS кіруецца і падтрымліваецца на <a href="https://evo-cms.com/" target="_blank">evo-cms.com</a>.</p>';
$_lang["custom_contenttype_message"] = 'Дадайце карыстальніцкія тыпы кантэнту для рэсурсаў. Каб дадаць новы запіс, увядзіце тып кантэнту ў тэкставае поле і націсніце кнопку «Дадаць».';
$_lang["custom_contenttype_title"] = 'Карыстальніцкія тыпы кантэнту';

$_lang["database_charset"] = 'Набор кодаў базы дадзеных';
$_lang["database_collation"] = 'Калекцыя для сартавання базы дадзеных';
$_lang["opcache"] = 'OPcache';
$_lang["jit"] = 'JIT';
$_lang["opcache_memory_details"] = '(%s выкарыстоўваецца / %s даступна), %s трапленняў / %s промахаў';
$_lang["opcache_reset_unavailable"] = 'скід недаступны';
$_lang["opcache_reset_complete"] = 'скід завершаны';
$_lang["opcache_reset_failed"] = 'скід не атрымаўся';
$_lang["worker_mode"] = 'Рэжым worker';
$_lang["sysinfo_worker_unavailable"] = 'патрабуецца FrankenPHP';
$_lang["sysinfo_worker_ignored"] = 'EVO_WORKER_MODE=1 не дзейнічае па-за FrankenPHP';
$_lang["sysinfo_worker_available"] = 'даступна: задайце EVO_WORKER_MODE=1 і EVO_WORKER_ORIGIN, затым перазапусціце сервер';
$_lang["sysinfo_worker_no_origin"] = 'EVO_WORKER_ORIGIN не зададзены, worker-працэсы не запусцяцца';
$_lang["sysinfo_worker_new_app"] = 'новае прыкладанне на кожны запыт';
$_lang["sysinfo_worker_kept_app"] = 'захаванае прыкладанне, эксперыментальна';
$_lang["sysinfo_worker_recycle"] = 'перазапускаецца пасля %s запытаў';
$_lang["database_name"] = 'Імя базы дадзеных';
$_lang["database_overhead"] = '<b style="color:#990033;">Заўвага:</b> лішняя прастора — гэта невыкарыстанае месца, зарэзерваванае MySQL. Каб вызваліць яго, націсніце значэнне лішняй прасторы для адпаведнай табліцы.';
$_lang["database_server"] = 'Сервер базы дадзеных';
$_lang["database_table_clickbackup"] = 'Рэзервовае капіраванне і загрузка выбраных табліц';
$_lang["database_table_clickhere"] = 'Націсніце тут';
$_lang["database_table_datasize"] = 'Памер дадзеных';
$_lang["database_table_droptablestatements"] = 'Аператары DROP TABLE.';
$_lang["database_table_effectivesize"] = 'Эфектыўны памер';
$_lang["database_table_indexsize"] = 'Памер індэксаў';
$_lang["database_table_overhead"] = 'Лішняя прастора';
$_lang["database_table_records"] = 'Запісы';
$_lang["database_table_tablename"] = 'Назва табліцы';
$_lang["database_table_totals"] = 'Агульныя вынікі';
$_lang["database_table_totalsize"] = 'Агульны памер';
$_lang["database_tables"] = 'Табліцы базы дадзеных';
$_lang["database_version"] = 'Версія базы дадзеных';

$_lang["date"] = 'Дата';
$_lang["datechanged"] = 'Дата зменена';
$_lang["datepicker_offset"] = 'Зрушэнне выбару даты';
$_lang["datepicker_offset_message"] = 'Колькасць гадоў, якія трэба паказваць у мінулым у календары выбару даты.';
$_lang["datetime_format"] = 'Фармат даты і часу';
$_lang["datetime_format_message"] = 'Фармат, які выкарыстоўваецца для адлюстравання даты і часу ў дыспетчары.';

$_lang["default"] = 'Па змаўчанні:';
$_lang["defaultcache_message"] = 'Аўтаматычна кэшаваць новыя рэсурсы па змаўчанні.';
$_lang["defaultcache_title"] = 'Кэшаванне па змаўчанні';
$_lang["defaultmenuindex_message"] = 'Аўтаматычна нумароўваць пункты меню па змаўчанні.';
$_lang["defaultmenuindex_title"] = 'Індэксацыя меню па змаўчанні';
$_lang["defaultpublish_message"] = 'Аўтаматычна публікаваць новыя рэсурсы па змаўчанні.';
$_lang["defaultpublish_title"] = 'Публікацыя па змаўчанні';
$_lang["defaultsearch_message"] = 'Аўтаматычна дазваляць пошук па новых рэсурсах па змаўчанні.';
$_lang["defaultsearch_title"] = 'Пошук па змаўчанні';
$_lang["defaulttemplate_message"] = 'Сістэмны шаблон, які будзе прызначацца па змаўчанні для новых рэсурсаў.';
$_lang["defaulttemplate_title"] = 'Сістэмны шаблон па змаўчанні';
$_lang["defaulttemplate_logic_title"] = 'Лагіка аўтаматычнага прызначэння шаблонаў';
$_lang["defaulttemplate_logic_general_message"] = 'Новыя рэсурсы будуць мець наступныя шаблоны, калі не будуць знойдзены:';
$_lang["defaulttemplate_logic_system_message"] = '<strong>Сістэма:</strong> сістэмны шаблон па змаўчанні.';
$_lang["defaulttemplate_logic_parent_message"] = '<strong>Бацька:</strong> той жа шаблон, што і бацькоўскі кантэйнер.';
$_lang["defaulttemplate_logic_sibling_message"] = '<strong>Брат:</strong> той жа шаблон, што і іншыя рэсурсы ў адным кантэйнеры.';

$_lang["delete"] = 'Выдаліць';
$_lang["delete_resource"] = 'Выдаліць рэсурс';
$_lang["delete_tags"] = 'Выдаліць тэгі';
$_lang["deleting_file"] = 'Выдаленне файла `%s`:';
$_lang["description"] = 'Апісанне';
$_lang["deselect_keywords"] = 'Адмяняць ключавыя словы';
$_lang["deselect_metatags"] = 'Ачысціць мета-тэгі';
$_lang["disabled"] = 'Адключана';
$_lang["doc_data_title"] = 'Прагляд дадзеных рэсурсу';
$_lang["documentation"] = 'Дакументацыя';

$_lang["duplicate"] = 'Дублікат';
$_lang["duplicate_alias_found"] = 'Рэсурс "%s" ужо мае псеўданім URL "%s". Калі ласка, увядзіце унікальны псеўданім URL.';
$_lang["duplicate_template_alias_found"] = 'Шаблон «%s» ужо мае псеўданім URL «%s». Калі ласка, увядзіце унікальны псеўданім.';
$_lang["duplicate_alias_message"] = 'Адзначце «Так», каб дазволіць захаванне дублікатаў псеўданімаў URL. <b>УВАГА: гэтая опцыя павінна быць уключана разам з опцыяй «Дружалюбны псеўданім URL-шляху», усталяванай на значэнне «Так», каб пазбегнуць праблем з сылкамі на рэсурсы.</b>';
$_lang["duplicate_alias_title"] = 'Дазволіць дублікаты псеўданімаў URL';
$_lang["duplicate_name_found_general"] = 'Ужо існуе %s з назвай «%s». Калі ласка, увядзіце унікальную назву.';
$_lang["duplicate_name_found_module"] = 'Ужо існуе модуль з назвай «%s». Калі ласка, увядзіце унікальную назву.';
$_lang["duplicated_el_suffix"] = 'Дублікат';

$_lang["edit"] = 'Рэдагаваць';
$_lang["edit_resource"] = 'Рэдагаваць рэсурс';
$_lang["edit_resource_title"] = 'Рэдагаваць рэсурс';
$_lang["edit_settings"] = 'Налады';
$_lang["editedon"] = 'Рэдагавана';
$_lang["editing_file"] = 'Рэдагаванне файла:';
$_lang["editor_css_path_message"] = 'Увядзіце шлях да CSS файла, які вы хочаце выкарыстоўваць у рэдактары. Лепш увесці абсалютны шлях з караня вашага сервера, напрыклад: /assets/site/style.css. Калі вы не плануеце загружаць стылі ў рэдактар, пакіньце гэта поле пустым.';
$_lang["editor_css_path_title"] = 'CSS шлях';

$_lang["email"] = 'Электронная пошта';
$_lang["email_sent"] = 'Электронны ліст адпраўлены';
$_lang["email_unique"] = 'Гэта адрас электроннай пошты ўжо выкарыстоўваецца!';
$_lang["emailsender_message"] = 'Адрас электроннай пошты адміністратара сайта. Гэты адрас будзе выкарыстоўвацца для адпраўкі сістэмных апавяшчэнняў і іншых паведамленняў.';
$_lang["emailsender_title"] = 'Адрас электроннай пошты адміністратара';
$_lang["emailsubject_default"] = 'Дадзеныя для ўваходу';
$_lang["emailsubject_message"] = 'Увядзіце тэму па змаўчанні для электроннага ліста рэгістрацыі.';
$_lang["emailsubject_title"] = 'Тэма электроннага ліста';

$_lang["empty_folder"] = 'Гэты кантэйнер пусты';
$_lang["empty_recycle_bin"] = 'Ачысціць кошык';
$_lang["empty_recycle_bin_empty"] = 'Няма выдаленых рэсурсаў для ачысткі.';
$_lang["enable_resource"] = 'Уключыць рэсурс';
$_lang["enable_sharedparams"] = 'Уключыць агульны доступ да параметраў';
$_lang["enable_sharedparams_msg"] = '<b>ЗАЎВАГА:</b> глабальны унікальны ідэнтыфікатар (GUID) будзе выкарыстоўвацца для адназначнай ідэнтыфікацыі гэтага модуля і яго агульных параметраў. GUID таксама выкарыстоўваецца для стварэння сувязі паміж модулем і ўбудовамі або фрагментамі, якія маюць доступ да агульных параметраў.';
$_lang["enabled"] = 'Уключаны';
$_lang["error"] = 'Памылка';
$_lang["error_sending_email"] = 'Памылка адпраўкі электроннага ліста';
$_lang["errorpage_message"] = 'Калі ласка, увядзіце ідэнтыфікатар апублікаванага і агульнадаступнага рэсурсу для перанакіравання карыстальнікаў пры запытах на неіснуючы рэсурс.';
$_lang["errorpage_title"] = 'Старонка памылкі';
$_lang["event_id"] = 'Ідэнтыфікатар падзеі';
$_lang["eventlog"] = 'Журнал падзей';
$_lang["eventlog_msg"] = 'Журнал падзей выкарыстоўваецца для адлюстравання інфармацыі, папярэджанняў і паведамленняў пра памылкі, якія адбываюцца ў менеджэры кантэнту. Стовпец «крыніца» паказвае раздзел дыспетчэра, у якім адбылася памылка.';
$_lang["eventlog_viewer"] = 'Прагляд падзей';
$_lang["everybody"] = 'Усе';
$_lang["existing_category"] = 'Існуючая катэгорыя';
$_lang["expand_tree"] = 'Разгарнуць дрэва сайтаў';
$_lang["failed_login_message"] = 'Колькасць няўдалых спроб уваходу, дазволеных перад блакіроўкай карыстальніка.';
$_lang["failed_login_title"] = 'Няўдалыя спробы ўваходу';
$_lang["fe_editor_lang_message"] = 'Выберыце мову для інтэрфейсу рэдактара.';
$_lang["fe_editor_lang_title"] = 'Мова інтэрфейсу рэдактара';

$_lang["filemanager_path_message"] = 'Часта сервер IIS некарэктна настаўляе параметр document_root, які выкарыстоўваецца файлавым мэнеджарам для вызначэння таго, што вы бачыце. Калі ў вас ёсць праблемы з файлавым мэнеджарам, пераканайцеся, што гэты шлях правільна паказвае на карань вашай ўстаноўкі Evolution CMS.';
$_lang["filemanager_path_title"] = 'Шлях файлавага мэнеджара';
$_lang["image_base_upload_dir_message"] = 'Вызначце каталог, у які будуць загружацца файлы гэтага вэб-карыстальніка ў браўзеры файлаў. Вы можаце выкарыстоўваць абсалютны шлях, плейсхолдер [(base_path)] або шлях адносна глабальнага каталога загрузкі. Пакіньце пусто, каб выкарыстоўваць сістэмнае значэнне па змаўчанні.';
$_lang["image_base_upload_dir_title"] = 'Кореневы каталог загрузкі браўзера файлаў';

$_lang["folder"] = 'Папка';
$_lang["forgot_password_email_instructions"] = 'Для змены пароля перайдзіце ў меню «Мой акаўнт».';
$_lang["forgot_password_email_intro"] = 'Быў запыт на змену пароля вашага акаўнта.';
$_lang["forgot_password_email_link"] = 'Націсніце тут, каб завяршыць працэс.';
$_lang["forgot_your_password"] = 'Забыліся пароль?';
$_lang["friendly_alias_message"] = 'Пры ўключэнні дружалюбных URL-адрасоў замест ідэнтыфікатара рэсурсу выкарыстоўваецца URL-псеўданім. Напрыклад, рэсурс з ідэнтыфікатарам 1 і псеўданімам "introduction", па ўмовах без прэфікса і з суфіксам ".html", будзе маты URL "introduction.html". Калі псеўданім не ўсталяваны, Evolution CMS створыць "1.html".';
$_lang["friendly_alias_title"] = 'Дружалюбныя URL-адрасы';
$_lang["friendlyurls_message"] = 'Выкарыстоўвайце дружалюбныя URL-адрасы для паляпшэння пашукавай аптымізацыі на серверах Apache з mod_rewrite або IIS з дадатковымі ўбудовамі. Для дадатковай інфармацыі глядзіце файл .htaccess у карані сайта дыстрыбутыва.';
$_lang["friendlyurls_title"] = 'Дружалюбныя URL-адрасы';
$_lang["friendlyurlsprefix_message"] = 'Налада прэфікса "старонка" ператворыць URL /index.php?id=2 на псеўданім URL "page2.html" (пры ўмове, што суфікс усталяваны ў .html).';
$_lang["friendlyurlsprefix_title"] = 'Дружалюбны прэфікс URL';
$_lang["friendlyurlsuffix_message"] = 'Любы выбраны вамі суфікс будзе працаваць, уключаючы варыянт без суфікса ў агульнасці. Напрыклад, ".aspx" будзе дадаваць .aspx да ўсіх URL-псеўданімаў.';
$_lang["friendlyurlsuffix_title"] = 'Дружалюбны суфікс URL';
$_lang["functionnotimpl"] = 'Функцыя не рэалізавана';
$_lang["functionnotimpl_message"] = 'Гэтая функцыя яшчэ не рэалізавана.';
$_lang["further_info"] = 'Дадатковая інфармацыя';
$_lang["global_tabs"] = 'Глабальныя ўкладкі';
$_lang["go"] = 'Перайсці';
$_lang["group_access_permissions"] = 'Доступ групы карыстальнікаў';
$_lang["group_tvs"] = 'Групавыя поля TV';
$_lang["guid"] = 'GUID';
$_lang["project_version"] = 'Версія праекта';
$_lang["help"] = 'Даведка';
$_lang["help_donate_msg"] = 'Купляйце каву распрацоўшчыкам Evolution CMS на <a href="https://ko-fi.com/evolutioncms" target="_blank">ko-fi.com/evolutioncms ☕</a>. Станьце прыхільнікам Evolution CMS сёння! ❤️ Ko-fi дазваляе падтрымаць любімых творцаў без камісій за ахвяраванні.';
$_lang["help_donate_title"] = 'На развіццё Evolution CMS';
$_lang["help_msg"] = '<b>Вы можаце атрымаць бясплатную падтрымку супольнасці, наведаўшы <a href="https://forum.evo.im/" target="_blank">форумы Evolution CMS</a>. Таксама ўзрастае колькасць дакументацыі і кіраўніцтваў па Evolution CMS, якія апісваюць практычна кожны аспект Evolution CMS.</p><p>Мы таксама плануем прапанаваць камерцыйную падтрымку для Evolution CMS. Калі вы цікавіцеся, калі ласка, звярніцеся да нас.';
$_lang["help_title"] = 'Даведка';
$_lang["hide_tree"] = 'Схаваць дрэва сайтаў';
$_lang["home"] = 'Галоўная';

$_lang["icon"] = 'Значок';
$_lang["icon_description"] = 'Значэнне CSS класу, напр. evo-icon evo-icon-star';
$_lang["id"] = 'ID';
$_lang["illegal_parent_child"] = 'Несапраўдны бацькоўскі элемент:\n\nРэсурс з\'яўляецца даччыным для выбранага рэсурсу.';
$_lang["illegal_parent_self"] = 'Несапраўдны бацькоўскі элемент:\n\nВыбраны рэсурс не можа быць самым сабе бацькам.';
$_lang["images_management"] = 'Кіраванне малюнкамі';
$_lang["import_files_found"] = '<b>Знойдзена %s рэсурсаў для імпарту...</b>';
$_lang["import_params"] = 'Імпарт агульных параметраў модуля';
$_lang["import_params_msg"] = 'Вы можаце імпартаваць параметры або налады модуля, выбраўшы назву модуля з выпадальнага меню вышэй. <b>УВАГА:</b> для таго, каб модулі паказваліся ў меню, гэты плагін/фрагмент павінен быць часткай спісу залежнасцей модуля, і для модуля павінен быць уключаны агульны доступ да параметраў.';
$_lang["import_parent_resource"] = 'Бацькоўскі рэсурс:';
$_lang["update_tree"] = 'Абнаўленне дрэва';
$_lang["update_tree_description"] = '<ul><li>- Шаблон дызайну базы дадзеных "Закрытыя табліцы", які зрабіць працу з дрэвам дакументаў зручнай і хуткай
                      <li>- Калі даныя ў дрэве абнаўляюцца не праз мадэль, існуе верагоднасць некарэктнай прывязкі дакументаў у базе дадзеных.
                      <li>- Гэтая аперацыя выправіць праблему, калі site_content не абнаўляецца праз мадэль (захаваць, стварыць) і спасылкі (закрыцця табліцы) не абнаўляюцца
                      <li>- Можна выканаць гэтую аперацыю ў рэжыме CLI з дапамогай каманды «php artisan closuretable: rebuild».</ul>';
$_lang["update_tree_danger"] = 'Калі ў вас больш за 1000 рэсурсаў, лепш выканаць гэтую аперацыю ў рэжыме CLI з дапамогай «php artisan closuretable: rebuild»';
$_lang["update_tree_time"] = 'Дрэва паспяхова абноўлена. Апрацаваныя дакументы: <b>%s</b><br>Час выканання: <b>%s</b> секунд.';
$_lang["info"] = 'Інфармацыя';
$_lang["information"] = 'Інфармацыя';
$_lang["inline"] = 'У радку';
$_lang["insert"] = 'Уставіць';
$_lang["maxImageWidth"] = 'Максімальная шырыня малюнка';
$_lang["maxImageHeight"] = 'Максімальная вышыня малюнка';
$_lang["clientResize"] = 'Змена памеру малюнкаў на баку кліента';
$_lang["clientResize_message"] = 'Калі ўключана, малюнкі будуць змененыя на баку кліента перад загрузкай на сервер';
$_lang["noThumbnailsRecreation"] = 'Ствараць мініяцюры толькі падчас загрузкі';
$_lang["noThumbnailsRecreation_message"] = 'Файлавы браўзер будзе ствараць мініяцюры толькі падчас загрузкі; мініяцюры не будуць стварацца для ўсіх малюнкаў, якія не маюць мініяцюр';
$_lang["thumbWidth"] = 'Максімальная шырыня мініяцюры';
$_lang["thumbHeight"] = 'Максімальная вышыня мініяцюры';
$_lang["thumbsDir"] = 'Каталог для мініяцюр';
$_lang["jpegQuality"] = 'Якасць сціскання JPEG';
$_lang["denyZipDownload"] = 'Забараніць загрузку zip-файлаў';
$_lang["denyExtensionRename"] = 'Забараніць перайменоўванне пашырэнняў файлаў';
$_lang["maxImageWidth_message"] = 'Калі разрозненне загружанага малюнка перавышае гэты паказчык, малюнак будзе аўтаматычна зменены. Пакажыце 0, каб адмаўіцца.';
$_lang["maxImageHeight_message"] = 'Калі разрозненне загружанага малюнка перавышае гэты паказчык, малюнак будзе аўтаматычна зменены. Пакажыце 0, каб адмаўіцца.';
$_lang["thumbWidth_message"] = 'Максімальная шырыня мініяцюры.';
$_lang["thumbHeight_message"] = 'Максімальная вышыня мініяцюры.';
$_lang["thumbsDir_message"] = 'Назва каталога для мініяцюр.';
$_lang["jpegQuality_message"] = 'Якасць сціскання JPEG для мініяцюр і змененых малюнкаў.';
$_lang["showHiddenFiles"] = 'Паказаць схаваныя файлы ў файлавым менеджэры';
$_lang["keyword"] = 'Ключавае слова';
$_lang["keywords"] = 'Ключавыя словы';
$_lang["keywords_intro"] = 'Для змены кіруйцеся інструкцыямі па уведзенні ў поле з ключавымі словамі, якія трэба змяніць. Каб выдаліць ключавае слова, адзначце гэтае поле "Выдаліць". Калі вы зменіце назву ключавага слова і адзначыце яго "Выдаліць", ключавае слова будзе выдалена, але перайменаванне не будзе ўжо доступна.';
$_lang["language_message"] = 'Выберыце мову для Evolution CMS.';
$_lang["language_title"] = 'Мова інтэрфейсу';
$_lang["last_update"] = 'Апошняе абнаўленне';
$_lang["launch_site"] = 'Перайсці да сайта';
$_lang["license"] = 'Ліцэнзія';
$_lang["link_attributes"] = 'Атрыбуты спасылкі';
$_lang["link_attributes_help"] = 'Уведзіце неабавязковыя атрыбуты для гэтай спасылкі, такія як target="_blank" або rel="external".';
$_lang["list_mode"] = 'Уключыць/выключыць рэжым спісу - выкарыстоўваецца для спісу ўсіх запісаў у сетцы.';
$_lang["loading_doc_tree"] = 'Загрузка дрэва дакументаў...';
$_lang["loading_menu"] = 'Загрузка меню...';
$_lang["loading_page"] = 'Калі ласка, пачакайце, пакуль Evolution CMS загрузіць старонку...';
$_lang["localtime"] = 'Мясцовы час';

$_lang["lock_htmlsnippet"] = 'Заблакаваць Чанк для рэдагавання';
$_lang["lock_htmlsnippet_msg"] = 'Толькі адміністратары (ідэнтыфікатар ролі 1) могуць рэдагаваць гэты Чанк.';
$_lang["lock_module"] = 'Модуль блакіроўкі для рэдагавання';
$_lang["lock_module_msg"] = 'Толькі адміністратары (ідэнтыфікатар ролі 1) могуць рэдагаваць гэты Модуль.';
$_lang["lock_msg"] = '%s зараз рэдагуе гэты %s. Пачакайце, пакуль іншы карыстальнік скончыць, і паўтарыце спробу.';
$_lang["lock_plugin"] = 'Убудова блакіроўкі для рэдагавання';
$_lang["lock_plugin_msg"] = 'Толькі адміністратары (ідэнтыфікатар ролі 1) могуць рэдагаваць гэты Плагін.';
$_lang["lock_settings_msg"] = '%s зараз рэдагуе гэтыя налады. Пачакайце, пакуль іншы карыстальнік скончыць, і паўтарыце спробу.';
$_lang["lock_snippet"] = 'Заблакаваць фрагмент для рэдагавання';
$_lang["lock_snippet_msg"] = 'Толькі адміністратары (ідэнтыфікатар ролі 1) могуць рэдагаваць гэты Фрагмент.';
$_lang["lock_template"] = 'Заблакаваць шаблон для рэдагавання';
$_lang["lock_template_msg"] = 'Толькі адміністратары (ідэнтыфікатар ролі 1) могуць рэдагаваць гэты Шаблон.';
$_lang["lock_tmplvars"] = 'Заблакаваць зменную шаблона для рэдагавання';
$_lang["lock_tmplvars_msg"] = 'Толькі адміністратары (ідэнтыфікатар ролі 1) могуць рэдагаваць гэтую Зменную шаблона.';
$_lang["locked"] = 'Заблакавана';

$_lang["login_allowed_days"] = 'Дазволеныя дні';
$_lang["login_allowed_days_message"] = 'Выберыце дні, у якія гэтаму карыстальніку дазволены ўваход.';
$_lang["login_allowed_ip"] = 'Дазволены IP-адрас';
$_lang["login_allowed_ip_message"] = 'Увядзіце IP-адрасы, з якіх гэтаму карыстальніку дазволена ўвайсці. <b>УВАГА: Падзяляйце некалькі IP-адрасоў коскамі (,)</b>';
$_lang["login_button"] = 'Увайсці';
$_lang["login_cancelled_install_in_progress"] = 'Зараз ідзе ўстаноўка/абнаўленне гэтага сайта. Калі ласка, паўтарыце спробу праз пару хвілін!';
$_lang["login_cancelled_site_was_updated"] = 'Усталяванне/абнаўленне на гэтым сайце было выканана, увайдзіце яшчэ раз!';
$_lang["login_captcha_message"] = 'Калі ласка, увядзіце код бяспекі, паказаны на малюнку. Калі вы не можаце прачытаць код, націсніце на выяву, каб стварыць новую, або звярніцеся да адміністратара сайта.';
$_lang["login_homepage"] = 'Галоўная старонка ўваходу';
$_lang["login_homepage_message"] = 'Увядзіце ідэнтыфікатар рэсурсу, на які вы хочаце накіраваць карыстальніка пасля таго, як ён/яна ўвайшлі ў сістэму. <b>УВАГА: пераканайцеся, што ўведзены ідэнтыфікатар належыць існуючаму рэсурсу, а таксама што ён апублікаваны і даступны для гэтага карыстальніка!</b>';
$_lang["login_message"] = 'Калі ласка, увядзіце ўліковыя дадзеныя для ўваходу, каб пачаць сеанс мэнэджэра. Імя карыстальніка і пароль адчувальныя да рэгістра, таму ўводзьце іх уважліва!';
$_lang["logo_slogan"] = 'Evolution CMS - \nСтварайце і рабіце больш з меншымі выдаткамі';
$_lang["logout"] = 'Выйсці з сістэмы';
$_lang["long_title"] = 'Доўгі загаловак';

$_lang["manager"] = 'Мэнэджэр';
$_lang["manager_lockout_message"] = 'Зараз вы ўвайшлі ў Мэнэджэр кантэнту. Калі вы жадаеце закрыць сеанс уваходу, націсніце кнопку «Выхад». <br>Каб перайсці на стартавую або галоўную старонку, націсніце кнопку «Галоўная».';
$_lang["manager_permissions"] = 'Дазволы мэнэджэра';
$_lang["manager_theme"] = 'Тэма мэнэджэра';
$_lang["manager_theme_message"] = 'Выберыце тэму для Content Manager.';
$_lang["manager_theme_mode"] = 'Колеравая схема:';
$_lang["manager_theme_mode1"] = 'Усё светла';
$_lang["manager_theme_mode2"] = 'Загаловак цёмны';
$_lang["manager_theme_mode3"] = 'Загаловак і бакавая панэль цёмныя';
$_lang["manager_theme_mode4"] = 'Усё цёмна';
$_lang['manager_theme_mode_message'] = 'Гэты параметр выкарыстоўваецца як "па змаўчанні" і можа быць адменены мэнэджэрам пры выкарыстанні кнопкі пераключэння рэжыму колеру тэмы ў дрэве рэсурсаў: <i class="evo-icon evo-icon-lg evo-icon-brightness-half"></i>';
$_lang['manager_theme_mode_title'] = 'Пераключальнік каляровага рэжыму тэмы';
$_lang["menu_order_error"] = 'Парадак меню не захаваны. Перазагрузіце панэль кіравання і паспрабуйце зноў.';
$_lang["menu_order_publish"] = 'Выкарыстоўваць мой парадак меню для ўсіх';
$_lang["menu_order_publish_confirm"] = 'Зрабіць ваш парадак меню стандартным для ўсіх менеджэраў? У менеджэраў, якія самі ўпарадкавалі меню, застанецца іх уласны парадак.';
$_lang["menu_order_reset"] = 'Скінуць мой парадак меню';
$_lang["menu_order_reset_site"] = 'Скінуць парадак меню сайта';
$_lang["menu_order_reset_site_confirm"] = 'Выдаліць парадак меню, зададзены для ўсіх менеджэраў?';

$_lang["meta_keywords"] = 'META Ключавыя словы';
$_lang["metatag_intro"] = 'На гэтай старонцы вы можаце выдаляць, ствараць або рэдагаваць мета-тэгі. Каб звязаць META-тэгі з Рэсурсамі, пстрыкніце на ўкладцы <u>META Keywords</u> пры рэдагаванні рэсурсу і абярыце патрэбныя META-тэгі і ключавыя словы. Каб дадаць новы тэг, увядзіце назву і значэнне і націсніце кнопку «Дадаць тэг». Каб адрэдагаваць тэг, націсніце на назву тэга ў сетцы дадзеных.';
$_lang["metatag_notice"] = 'Для атрымання дадатковай інфармацыі вы можаце звярнуцца да сайта <a href="http://www.html-reference.com/META.asp" target="_blank">Даведніка па HTML</a>. Гэта не поўны спіс магчымых метатэгаў.';
$_lang["metatags"] = 'МЕТА-тэгі';
$_lang["mgr_access_permissions"] = 'Правы доступу мэнэджэра';
$_lang["mgr_login_start"] = 'Запуск уваходу ў мэнэджэр';
$_lang["mgr_login_start_message"] = 'Калі ласка, увядзіце ідэнтыфікатар рэсурсу, на які вы хочаце накіраваць карыстальніка пасля таго, як ён/яна ўвайшлі ў мэнэджэр. <b>УВАГА: пераканайцеся, што ўведзены ідэнтыфікатар належыць існуючаму рэсурсу, а таксама што ён апублікаваны і даступны для гэтага карыстальніка!</b>';

$_lang["mgrlog_action"] = 'Дзеянне';
$_lang["mgrlog_actionid"] = 'Ідэнтыфікатар дзеяння';
$_lang["mgrlog_anyall"] = 'Любы/Усе';
$_lang["mgrlog_datecheckfalse"] = 'checkdate() вярнуў false.';
$_lang["mgrlog_datefr"] = 'Дата з';
$_lang["mgrlog_dateinvalid"] = 'Няправільны фармат даты.';
$_lang["mgrlog_dateto"] = 'Дата да';
$_lang["mgrlog_emptysrch"] = 'Ваш пошукавы запыт вярнуў пусты набор вынікаў (г.зн. адпаведныя журналы не знойдзены).';
$_lang["mgrlog_field"] = 'Палявы';
$_lang["mgrlog_itemid"] = 'Ідэнтыфікатар тавару';
$_lang["mgrlog_itemname"] = 'Назва прадмета';
$_lang["mgrlog_msg"] = 'паведамленне';
$_lang["mgrlog_noquery"] = 'Пошукавы запыт яшчэ не ўведзены.';
$_lang["mgrlog_qresults"] = 'Вынікі запыту';
$_lang["mgrlog_query"] = 'Рэгістрацыя запытаў';
$_lang["mgrlog_query_msg"] = 'Калі ласка, зрабіце выбар для прагляду журналаў. Вы можаце выбраць запісы журнала па даце, але майце на ўвазе, што даты, якія вы ўводзіце, не з\'яўляюцца ўключнымі - каб выбраць кожны запіс журнала за 01-01-2004, усталюйце «дата з» на 01-01-2004 і «дата да» на 02 -01-2004.<br /><br />Паведамленне і дзеянне звычайна супадаюць. Калі вы шукаеце канкрэтнае паведамленне, лепш усталяваць дзеянне на «Любыя/Усе».';
$_lang["mgrlog_results"] = 'Колькасць вынікаў';
$_lang["mgrlog_searchlogs"] = 'Журналы пошуку';
$_lang["mgrlog_sortinst"] = 'Сартуйце табліцу, націскаючы на ​​загалоўкі слупкоў. Калі журналы занадта вялікія, <a href="index.php?a=55">ачысціце файл журнала</a>, каб выдаліць усе запісы журнала да гэтага часу. Гэта не можа быць адменена!';
$_lang["mgrlog_time"] = 'Час';
$_lang["mgrlog_user"] = 'Карыстальнік';
$_lang["mgrlog_username"] = 'Імя карыстальніка';
$_lang["mgrlog_value"] = 'Каштоўнасць';
$_lang["mgrlog_view"] = 'Прагляд часопісаў мэнэджэра';

$_lang["evo_release_title"] = 'Рэлізы Evolution CMS';
$_lang["modx_security_notices"] = 'Заўвагі па бяспецы Evolution CMS';
$_lang["evo_version"] = 'Версія Evolution CMS';

$_lang["name"] = 'Імя карыстальніка';

$_lang["no"] = 'Няма';
$_lang["no_active_users_found"] = 'Актыўныя карыстальнікі не знойдзены.';
$_lang["no_activity_message"] = 'Вы яшчэ не стваралі і не рэдагавалі ніякія рэсурсы.';
$_lang["no_category"] = 'Без катэгорыі';
$_lang["no_docs_pending_publishing"] = 'Няма рэсурсаў, якія чакаюць публікацыі.';
$_lang["no_docs_pending_pubunpub"] = 'Падзеі не знойдзены';
$_lang["no_docs_pending_unpublishing"] = 'Няма рэсурсаў, якія чакаюць адмены публікацыі.';
$_lang["no_edits_creates"] = 'Ніякіх змяненняў і стварэнняў не знойдзена.';
$_lang["no_groups_found"] = 'Групы не знойдзены.';
$_lang["no_keywords_found"] = 'Зараз няма ключавых слоў.';
$_lang["no_records_found"] = 'Запісы не знойдзены.';
$_lang["no_results"] = 'Нічога не знойдзена';
$_lang["nologentries_message"] = 'Калі вы праглядаеце аўдытарскі след, увядзіце колькасць запісаў у журнале, якія паказваюцца на старонцы.';
$_lang["nologentries_title"] = 'Колькасць запісаў у журнале';
$_lang["none"] = 'Няма';
$_lang["noresults_message"] = 'Увядзіце колькасць вынікаў для паказу ў сетцы даных пры праглядзе спісаў і вынікаў пошуку.';
$_lang["noresults_title"] = 'Колькасць вынікаў';
$_lang["not_deleted"] = 'Не быў выдалены.';
$_lang["not_set"] = 'Не ўстаноўлена';

$_lang["offline"] = 'У аўтаномным рэжыме';

$_lang["online"] = 'Анлайн';
$_lang["onlineusers_action"] = 'Дзеянне';
$_lang["onlineusers_actionid"] = 'Дзеянне-ID';
$_lang["onlineusers_ipaddress"] = 'IP-адрас';
$_lang["onlineusers_lasthit"] = 'Апошні ўдар';
$_lang["onlineusers_message"] = 'Гэты спіс паказвае ўсіх карыстальнікаў, актыўных на працягу апошніх 20 хвілін (бягучы час)';
$_lang["onlineusers_title"] = 'Онлайн-карыстальнікі';
$_lang["onlineusers_user"] = 'Імя карыстальніка';
$_lang["onlineusers_userid"] = 'ID карыстальніка';

$_lang["optimize_table"] = 'Націсніце тут, каб аптымізаваць гэтую табліцу';

$_lang["page_data_alias"] = 'Псеўданім';
$_lang["page_data_cacheable"] = 'Кэшуецца';
$_lang["page_data_cacheable_help"] = 'Гэта дазваляе захаваць рэсурс у кэшы сайта і ўплывае на ўсе сніпеты на старонцы.';
$_lang["page_data_cached"] = '<b>Крыніца атрымана з кэша:</b>';
$_lang["page_data_changes"] = 'Змены';
$_lang["page_data_contentType"] = 'Тып Інтэрнэт-носьбіта';
$_lang["page_data_contentType_help"] = 'Выберыце тып кантэнту для гэтага рэсурсу. Калі вы не ўпэўненыя, які тып кантэнту павінен мець рэсурс, проста пакіньце яго як text/html.';
$_lang["page_data_created"] = 'Стварылі';
$_lang["page_data_edited"] = 'Адрэдагавана';
$_lang["page_data_editor"] = 'Рэдагаваць з дапамогай рэдактара фарматаванага тэксту';
$_lang["page_data_folder"] = 'Рэсурс - гэта кантэйнер';
$_lang["page_data_general"] = 'Генерал';
$_lang["page_data_markup"] = 'Разметка/структура';
$_lang["page_data_mgr_access"] = 'Менеджэрскі доступ';
$_lang["page_data_notcached"] = 'Гэты рэсурс яшчэ не кэшаваны.';
$_lang["page_data_publishdate"] = 'Дата публікацыі';
$_lang["page_data_publishdate_help"] = 'Калі вы ўсталюеце дату публікацыі, рэсурс будзе апублікаваны, як толькі наступіць дата публікацыі. Націсніце на значок календара, каб выбраць дату, або на значок побач, каб выдаліць дату публікацыі. Гэта будзе азначаць, што рэсурс ніколі не будзе аўтаматычна апублікаваны.';
$_lang["page_data_scheduled_publishdate"] = 'Запланаваная дата публікацыі';
$_lang["page_data_scheduled_publishdate_help"] = 'Калі задаць запланаваную дату публікацыі, рэсурс будзе апублікаваны пры надыходзе гэтай даты. Пакіньце пустым, каб не планаваць аўтаматычную публікацыю.';
$_lang["page_data_actual_publishdate"] = 'Фактычная дата публікацыі';
$_lang["page_data_actual_publishdate_help"] = 'Поле толькі для чытання са значэннем publishedon. Паказвае, калі рэсурс фактычна быў апублікаваны.';
$_lang["page_data_published"] = 'Апублікавана';
$_lang["page_data_searchable"] = 'Пошук';
$_lang["page_data_searchable_help"] = 'Усталяванне галачкі ў гэтым полі дазволіць пошук па рэсурсу. Вы таксама можаце выкарыстоўваць гэтае поле для іншых мэтаў у сваіх фрагментах.';
$_lang["page_data_source"] = 'Крыніца';
$_lang["page_data_status"] = 'Статус';
$_lang["page_data_template"] = 'Выкарыстоўвае шаблон';
$_lang["page_data_template_help"] = 'Выберыце шаблон для гэтага рэсурсу.';
$_lang["page_data_title"] = 'Дадзеныя старонкі';
$_lang["page_data_unpublishdate"] = 'Дата адмены публікацыі';
$_lang["page_data_unpublishdate_help"] = 'Калі вы ўсталюеце дату адмены публікацыі, публікацыя рэсурсу будзе адменена, як толькі наступіць дата адмены публікацыі. Націсніце на значок календара, каб выбраць дату, або на значок побач, каб выдаліць дату адмены публікацыі. Гэта будзе азначаць, што публікацыя рэсурсу ніколі не адмяняецца аўтаматычна.';
$_lang["page_data_unpublished"] = 'Не апублікавана';
$_lang["page_data_web_access"] = 'Інтэрнэт-доступ';

$_lang["pagetitle"] = 'Назва рэсурсу';
$_lang["pagination_table_first"] = 'Першы';
$_lang["pagination_table_gotopage"] = 'Перайсці на старонку';
$_lang["pagination_table_last"] = 'Апошні';
$_lang["paging_first"] = 'Першы';
$_lang["paging_last"] = 'Апошні';
$_lang["paging_next"] = 'Наступны';
$_lang["paging_prev"] = 'Папярэдні';
$_lang["paging_showing"] = 'Паказ';
$_lang["paging_to"] = 'Каб';
$_lang["paging_total"] = 'Усяго';
$_lang["parameter"] = 'Параметр';
$_lang["parse_docblock"] = 'Разабраць DocBlock';
$_lang["parse_docblock_msg"] = 'Увага (!): <b>Скідае</b> сапраўднае імя, канфігурацыю, апісанне і катэгорыю да значэнняў па змаўчанні шляхам разбору зыходнага кода.';

$_lang["password"] = 'Пароль';
$_lang["password_change_request"] = 'Запыт на змену пароля';
$_lang["password_recovery_requested"] = 'Калі ўліковы запіс з такім адрасам электроннай пошты існуе, на яго адпраўлены ліст са спасылкай для аднаўлення пароля.';
$_lang["password_recovery_throttled"] = 'Занадта шмат запытаў на аднаўленне пароля. Паўтарыце спробу пазней.';
$_lang["password_confirmed"] = 'Паролі не супадаюць';
$_lang["password_gen_gen"] = 'Дазвольце Evolution CMS стварыць пароль.';
$_lang["password_gen_length"] = 'Пароль, які вы ўказваеце, павінен быць не менш за 6 сімвалаў.';
$_lang["password_gen_method"] = 'Новы метад стварэння пароля';
$_lang["password_gen_specify"] = 'Дазвольце ўказаць пароль:';
$_lang["password_method"] = 'Спосаб апавяшчэння аб паролі';
$_lang["password_method_email"] = 'Адправіць новы пароль па электроннай пошце.';
$_lang["password_method_screen"] = 'Паказаць новы пароль на экране.';
$_lang["password_msg"] = 'Новы пароль для <b>:username</b>: <b>:password</b>';

$_lang["php_version_check"] = 'Evolution CMS сумяшчальная з версіяй PHP 7.4 і вышэй. Гэты сервер выкарыстоўвае версію %s%. Абнавіце ўстаноўку PHP!';

$_lang["preview"] = 'Папярэдні прагляд';
$_lang["preview_msg"] = 'Гэта папярэдні прагляд вашых апошніх захаваных зменаў. <a href="javascript:;" onclick="saveRefreshPreview();">Націсніце тут</a>, каб захаваць і абнавіць бягучыя змены';
$_lang["preview_resource"] = 'Рэсурс для папярэдняга прагляду';
$_lang["preview_unsupported_url"] = 'Гэтую спасылку немагчыма папярэдне праглядзець: з мэнэджэра адкрываюцца толькі адрасы http і https.';

$_lang["private"] = 'Прыватны';
$_lang["public"] = 'Грамадскі';
$_lang["publish_date"] = 'Дата публікацыі';
$_lang["publish_events"] = 'Падзеі публікацыі';
$_lang["publish_resource"] = 'Апублікаваць рэсурс';

$_lang["rb_base_dir_message"] = 'Увядзіце фізічны шлях да каталога браўзэра файлаў. Гэты параметр звычайна ствараецца аўтаматычна. Аднак, калі вы выкарыстоўваеце IIS, Evolution CMS можа не здольны самастойна адразіць шлях, што можа вызваць памылку ў браўзэры файлаў. У такім выпадку ўвядзіце тут шлях да каталога малюнкаў (шлях, які вы бачыце ў правадыру Windows). <b>УВАГА:</b> Каталог браўзэра файлаў павінен ўтрымліваць падкаталогі images, files, flash і media для правільнай работы браўзэра файлаў.';
$_lang["rb_base_dir_title"] = 'Базавы шлях браўзэра файлаў';
$_lang["rb_base_url_message"] = 'Увядзіце віртуальны шлях да каталога браўзэра файлаў. Гэты параметр звычайна ствараецца аўтаматычна. Аднак, калі вы выкарыстоўваеце IIS, Evolution CMS можа не здольны самастойна адразіць URL-адрас, што можа вызваць памылку ў браўзэры файлаў. У такім выпадку ўвядзіце тут URL-адрас каталога малюнкаў (URL-адрас, які вы ўвялі б у Internet Explorer).';
$_lang["rb_base_url_title"] = 'URL браўзэра файлаў';
$_lang["rb_message"] = 'Выберыце "так", каб уключыць браўзэр файлаў. Гэта дазволіць вашым карыстальнікам праглядаць і загружаць на сервер такія файлы, як выявы, флэш і мультымедыйныя файлы.';
$_lang["rb_title"] = 'Уключыць браўзэр файлаў';
$_lang["rb_webuser_message"] = 'Вы хочаце дазволіць Інтэрнэт-карыстальнікам выкарыстоўваць браўзэр файлаў? <b>ПАПЯРЭДЖАННЕ:</b> Дазвол Інтэрнэт-карыстальнікам выкарыстоўваць браўзэр файлаў дазваляе доступ да файліў, якія доступны менеджарам. Выкарыстоўвайце гэты параметр толькі для надзейных карыстальнікаў Інтэрнэту.';
$_lang["rb_webuser_title"] = 'Онлайн-карыстальнікі?';
$_lang["recent_docs"] = 'Апошнія рэсурсы';
$_lang["recommend_setting_change_title"] = 'Рэкамендаванае змена налад';
$_lang["recommend_setting_change_description"] = 'Ваш сайт не настроены для праверкі HTTP_REFERER у ўваходных запытах да Мэнэджэра. Мы настойліва рэкамендуем уключыць гэты параметр, каб знізіць рызыку атакі CSRF (Cross Site Request Forgery).';
$_lang["references"] = 'Спасылкі';
$_lang["refresh_cache"] = 'Кэш: знойдзена <b>%s</b> файлаў у каталогу кэша і выдалена <b>%d</b> файлаў кэша. <p>Новыя файлы кэша будуць створаны пры запытах старонак.</p>';
$_lang["refresh_published"] = '<b>%s</b> рэсурсаў апублікавана.';
$_lang["refresh_site"] = 'Ачысціць кэш';
$_lang["refresh_title"] = 'Абнавіць сайт';
$_lang["refresh_tree"] = 'Абнавіць дрэва сайта';
$_lang["refresh_unpublished"] = 'Публікацыя <b>%s</b> рэсурсаў была адменена.';
$_lang["release_date"] = 'Дата выпуску';

$_lang["remember_last_tab"] = 'Запомніць апошнія ўкладкі';
$_lang["remember_last_tab_message"] = 'Старонкі з панэлем укладак загружаюцца з апошняй прагляджанай ўкладкай, замест першай па змаўчанні';
$_lang["remember_username"] = 'Запомніць мяне';
$_lang["remove"] = 'Выдаліць';
$_lang["remove_date"] = 'Выдаліць дату';
$_lang["remove_locks"] = 'Зняць блакіроўкі';
$_lang["rename"] = 'Перайменаваць';
$_lang["reports"] = 'Даклады';
$_lang["report_issues"] = 'Паведаміць аб праблемах';
$_lang["required_field"] = 'Поле: абавязковае';
$_lang["require_tagname"] = 'Патрабуецца імя тэга';
$_lang["require_tagvalue"] = 'Патрабуецца значэнне тэга';
$_lang["reserved_name_warning"] = 'Вы выкарысталі зарэзерваванае імя.';
$_lang["reset"] = 'Скінуць';
$_lang["reset_failedlogins"] = 'Скінуць колькасць няўдалых спроб уваходу';
$_lang["reset_sort_order"] = 'Скінуць парадак сартавання';

$_lang["manager_access_permissions"] = 'Дазвол на доступ мэнэджэра';
$_lang["manage_groups"] = 'Кіраванне дакументамі і групамі карыстальнікаў';
$_lang["manage_document_permissions"] = 'Кіраванне дазволамі дакументаў';
$_lang["manage_module_permissions"] = 'Кіраванне дазволамі модуля';
$_lang["manage_tv_permissions"] = 'Кіраванне дазволамі ТБ';

$_lang["rss_url_releases_default"] = 'https://evo.im/rss/releases.xml';
$_lang["rss_url_releases_message"] = 'Увядзіце URL-адрас RSS-стужкі рэлізаў EVO.';
$_lang["rss_url_releases_title"] = 'RSS-стужка рэлізаў EVO';
$_lang["rss_url_extras_default"] = 'https://evo.im/rss/extras.xml';
$_lang["rss_url_extras_message"] = 'Увядзіце URL-адрас RSS-стужкі дадаткаў EVO.';
$_lang["rss_url_extras_title"] = 'RSS-стужка рэлізаў Extras';

$_lang["run_module"] = 'Запусціць модуль';
$_lang["save"] = 'Захаваць';
$_lang["save_all_changes"] = 'Захаваць усе змены';
$_lang["save_tag"] = 'Захаваць тэг';
$_lang["saving"] = 'Ідзе захаванне, калі ласка, пачакайце...';

$_lang["search"] = 'Пошук';
$_lang["search_criteria"] = 'Крытэрыі пошуку';
$_lang["search_criteria_content"] = 'Пошук па змесце';
$_lang["search_criteria_content_msg"] = 'Знайсці ўсе рэсурсы, у змесце якіх ёсць уведзены тэкст.';
$_lang["search_criteria_id"] = 'Пошук па ID';
$_lang["search_criteria_id_msg"] = 'Увесьце ідэнтыфікатар рэсурсу для хуткага пошуку.';
$_lang["search_criteria_top"] = 'Пошук у асноўных палёў';
$_lang["search_criteria_top_msg"] = 'Загалоўкі старонкі, доўгія загалоўкі, псеўданімы, ідэнтыфікатары';
$_lang["search_criteria_template_id"] = 'Пошук па ID шаблона';
$_lang["search_criteria_template_id_msg"] = 'Знайсці ўсе рэсурсы з дадзеным шаблонам.';
$_lang["search_criteria_url_msg"] = 'Знайсці рэсурс па дакладным URL.';
$_lang["search_criteria_longtitle"] = 'Пошук па доўгаму загалоўку';
$_lang["search_criteria_longtitle_msg"] = 'Знайсці ўсе рэсурсы з уведзеным тэкстам у доўгім загалоўку.';
$_lang["search_criteria_title"] = 'Пошук па загалоўку';
$_lang["search_criteria_title_msg"] = 'Знайсці ўсе рэсурсы з уведзеным тэкстам у загалоўку.';
$_lang["search_empty"] = 'Ваш пошук не далі вынікаў. Калі ласка, пашырце крытэрыі пошуку і паўторыце спробу.';
$_lang["search_item_deleted"] = 'Гэты элемент быў выдалены';
$_lang["search_results"] = 'Вынікі пошуку';
$_lang["search_results_returned_desc"] = 'Апісанне';
$_lang["search_results_returned_id"] = 'ID';
$_lang["search_results_returned_msg"] = 'Вашы крытэрыі пошуку вярнулі <b>%s</b> рэсурсаў. Калі вяртаецца шмат вынікаў, паспрабуйце ўвесці больш канкрэтны пошук.';
$_lang["search_results_returned_title"] = 'Назва';
$_lang["search_view_docdata"] = 'Праглядзець гэты элемент';

$_lang["security"] = 'Бяспека';
$_lang["extras_release_tab"] = 'Рэлізы Evolution CMS Extras';
$_lang["extras_release_title"] = 'Рэлізы Evolution CMS Extras';

$_lang["select_date"] = 'Выберыце дату';
$_lang["send"] = 'Адправіць';
$_lang["server_protocol_http"] = 'http';
$_lang["server_protocol_https"] = 'https';
$_lang["server_protocol_message"] = 'Калі ваш сайт падтрымлівае https, вы можаце паказаць гэта тут.';
$_lang["server_protocol_title"] = 'Пратакол сервера';
$_lang["serveroffset"] = 'Зрушэнне адносна UTC';
$_lang["serveroffset_message"] = 'Колькасць гадзін, якая дадаецца да UTC для часу, што ядро захоўвае і паказвае; 0 азначае сам UTC, а не час сервера. «Аўтаматычна» выкарыстоўвае часавы пояс сайта з улікам летняга часу. Бягучы час UTC: <b>[%s]</b>, сайт паказвае <b>[%s]</b>.';
$_lang["serveroffset_title"] = 'Зрушэнне адносна UTC (састарэла, будзе выдалена ў 3.7)';
$_lang["site_timezone_title"] = 'Часавы пояс сайта';
$_lang["site_timezone_message"] = 'Выберыце часавы пояс IANA. Ён ужываецца да PHP і праграмы і аўтаматычна ўлічвае летні час.';
$_lang["serveroffset_deprecated_message"] = '<b>Састарэла:</b> лік — гэта фіксаванае зрушэнне адносна UTC, якое не ўлічвае летні час. Аддавайце перавагу варыянту «Аўтаматычна». Пераключэнне паміж «Аўтаматычна» і лікам пераўтварае запланаваныя даты публікацыі і час у журнале падзей.';
$_lang["serveroffset_automatic"] = 'Аўтаматычна (часавы пояс сайта)';
$_lang["servertime"] = 'Час сервера';
$_lang["set_automatic"] = 'Аўтаматычна';
$_lang["set_default"] = 'Па змаўчанні';
$_lang["set_default_all"] = 'Усталяваць усё па змаўчанні';

$_lang["settings_after_install"] = 'Так як гэта новая ўсталёўка, вам неабходна прагледзець гэтыя налады і змяніць любыя, калі вы жадаеце. Пасля прагляду налад націсніце "Захаваць", каб абнавіць базу налад.';
$_lang["settings_config"] = 'Канфігурацыя';
$_lang["settings_dependencies"] = 'Залежнасці';
$_lang["settings_events"] = 'Сістэмныя падзеі';
$_lang["settings_furls"] = 'Дружалюбныя URL-адрасы';
$_lang["settings_general"] = 'Агульныя';
$_lang["settings_group_tv_message"] = 'Выберыце, ці хочаце групаваць зменныя шаблона па раздзелах або ўкладках (нявыканана "Катэгорыя ТБ") падчас рэдагавання рэсурса';
$_lang["settings_group_tv_options"] = 'Не, Раздзелы ў Агульным, Укладкі ў Агульным, Раздзелы ў новай ўкладцы, Укладкі ў новай ўкладцы, Новыя ўкладкі';
$_lang["settings_misc"] = 'Розныя';
$_lang["settings_security"] = 'Бяспека';
$_lang["settings_KC"] = 'Файлавы браўзер';
$_lang["settings_page_settings"] = 'Налады старонкі';
$_lang["settings_photo"] = 'Фота';
$_lang["settings_properties"] = 'Уласцівасці';
$_lang["settings_site"] = 'Сайт';
$_lang["settings_strip_image_paths_message"] = 'Калі ўсталявана значэнне «Не», Evolution CMS будзе запісваць SRC файлаў браўзера (малюнкі, файлы, флэш-памяці і г.д.) як абсалютныя URL-адрасы. Адносныя URL-адрасы карысныя, калі вы жадаеце перанесьці ўстаноўку Evolution CMS, напрыклад, з тэставага сайту на вытворчы. Калі вы не ведаеце, што гэта значыць, лепш пакінуць "Так".';
$_lang["settings_strip_image_paths_title"] = 'Запісваць шляхі файлаў браўзера?';
$_lang["settings_templvars"] = 'Зменныя шаблона';
$_lang["settings_title"] = 'Налады сістэмы';
$_lang["settings_ui"] = 'Інтэрфейс і магчымасці';
$_lang["settings_users"] = 'Карыстальнікі';
$_lang["settings_email_templates"] = 'Электронная пошта і шаблоны';

$_lang["show_fullscreen_btn_message"] = 'Кнопка пераключэння ў рэжым "Поўны экран".';
$_lang["show_newresource_btn_message"] = 'Паказаць кнопку "Новы рэсурс" у меню.';
$_lang["settings_show_picker_message"] = 'Наладзьце тэму кіравання і захавайце яе ў лакальным сховішчы.';
$_lang["show_fullscreen_btn"] = 'Кнопка "Поўны экран"';
$_lang["show_newresource_btn"] = 'Кнопка "Новы рэсурс"';

$_lang["show_meta"] = 'Паказаць укладку META Keywords';
$_lang["show_meta_message"] = 'Паказваць састарэлую ўкладку META Keywords пры рэдагаванні рэсурсаў у дыспетчары.';
$_lang["show_tree"] = 'Паказаць дрэва сайта';
$_lang["show_picker"] = 'Паказаць пераключальнік колераў';
$_lang["showing"] = 'Паказ';
$_lang["signupemail_message"] = 'Усталюйце паведамленне электроннай пошты, якое адпраўляецца карыстальнікам пры стварэнні ўліковых запісаў, уключаючы іх імя карыстальніка і пароль.<br /><b>Заўвага:</b> наступныя запаўняльнікі замяняюцца Менеджарам кантэнту пры адпраўцы паведамлення: <br />[+sname+] - Назва вашага вэб-сайта, <br />[+saddr+] - Ваш адрас электроннай пошты вэб-сайта, <br />[+surl+] - URL-адрас вашага сайта, <br />[+uid+] - імя або ідэнтыфікатар карыстальніка, <br />[+pwd+] - пароль карыстальніка, <br />[+ufn+] - поўнае імя карыстальніка. <br />[+u_first_name+] - Імя карыстальніка. <br />[+u_last_name+] - Прозвішча карыстальніка. <br />[+u_middle_name+] - імя па бацьку карыстальніка. Пакіньце [+uid+] і [+pwd+] у электронным лісце, інакш імя карыстальніка і пароль не будуць адпраўлены па пошце, і вашы карыстальнікі не будуць ведаць сваё імя карыстальніка і пароль!';
$_lang["signupemail_title"] = 'Электронная пошта для рэгістрацыі';
$_lang["site"] = 'Сайт';
$_lang["site_schedule"] = 'Расклад';
$_lang["sitename_message"] = 'Увядзіце тут назву вашага сайта.';
$_lang["sitename_title"] = 'Назва сайта';
$_lang["sitestart_message"] = 'Увядзіце тут ідэнтыфікатар рэсурсу, які вы хочаце выкарыстоўваць у якасці хатняй старонкі. <b>УВАГА: пераканайцеся, што гэты ідэнтыфікатар, які вы ўводзіце, належыць існуючаму рэсурсу і што ён апублікаваны!</b>';
$_lang["sitestart_title"] = 'Старт сайта';
$_lang["sitestatus_message"] = 'Выберыце "Інтэрнэт", каб апублікаваць свой сайт у Інтэрнэце. Калі вы выберыце «Афлайн», вашы наведвальнікі ўбачаць паведамленне «Сайт недаступны» і не змогуць праглядаць сайт.';
$_lang["sitestatus_title"] = 'Статус сайта';
$_lang["siteunavailable_message"] = 'Паведамленне, якое паказваецца, калі сайт знаходзіцца ў аўтаномным рэжыме або калі ўзнікае памылка. <b>Заўвага: гэта паведамленне будзе адлюстроўвацца толькі ў тым выпадку, калі не ўстаноўлена опцыя «Старонка недаступная».</b>';
$_lang["siteunavailable_message_default"] = 'Сайт зараз недаступны.';
$_lang["siteunavailable_page_message"] = 'Увядзіце тут ідэнтыфікатар рэсурсу, які вы хочаце выкарыстоўваць у якасці аўтаномнай старонкі. <b>УВАГА: пераканайцеся, што гэты ідэнтыфікатар, які вы ўводзіце, належыць існуючаму рэсурсу і што ён апублікаваны!</b>';
$_lang["siteunavailable_page_title"] = 'Старонка сайта недаступная';
$_lang["siteunavailable_title"] = 'Паведамленне аб недаступнасці сайта';
$_lang["controller_namespace"] = 'Простора імёнаў кантролера';
$_lang["controller_namespace_message"] = 'Пакажыце поўную простору імёнаў, з якой варта браць кантролеры, напрыклад: <b>EvolutionCMS\\Main\\Controllers\\</b>';
$_lang["update_repository"] = 'Шлях да рэпазітарыя GitHub';
$_lang["update_repository_message"] = 'Увядзіце шлях да рэпазітарыя GitHub, напрыклад: <b>evocms-community/evolution</b>';

$_lang["sort_alphabetically"] = 'Сартаваць па алфавіце';
$_lang["sort_asc"] = 'Узыходзячы';
$_lang["sort_desc"] = 'Па сыходзе';
$_lang["sort_menuindex"] = 'Сартаванне па індэксе меню';
$_lang['sort_tree'] = 'Сартаванне дрэва сайтаў';
$_lang['sort_updating'] = 'Ідзе абнаўленне...';
$_lang['sort_updated'] = 'Абноўлены!';
$_lang['sort_nochildren'] = 'Бацька не мае дзяцей';
$_lang["sort_elements_msg"] = 'Перацягніце, каб змяніць парадак элементаў у спісе.';
$_lang["sort_select_group_msg"] = 'Shift+клік або на сэнсарным экране правядзіце ўбок (ці націсніце і ўтрымлівайце) і правядзіце па іх, каб вылучыць некалькі суседніх элементаў і перацягнуць іх разам. Ctrl+клік дадае або прыбірае асобныя элементы: перацягніце адзін з іх, і астатнія далучацца да яго адным блокам у сваім парадку.';

$_lang["source"] = 'Крыніца';
$_lang["stay"] = 'Працягнуць рэдагаванне';
$_lang["stay_new"] = 'Дадайце яшчэ';
$_lang["submit"] = 'Падаць';
$_lang["sys_alert"] = 'Абвестка сістэмы';
$_lang["sysinfo_activity_message"] = 'Гэты спіс паказвае, якія рэсурсы нядаўна рэдагаваліся вашымі карыстальнікамі.';
$_lang["sysinfo_userid"] = 'Карыстальнік';
$_lang["system"] = 'Сістэма';
$_lang["system_email_signup"] = 'Прывітанне [+uid+]

Вось вашы дадзеныя для ўваходу ў [+sname+] Content Manager:

Імя карыстальніка: [+uid+]
Пароль: [+pwd+]

Пасля ўваходу ў Content Manager ([+surl+]) вы можаце змяніць свой пароль.

З павагай,
Адміністратар сайта';

$_lang["system_email_webreminder"] = 'Прывітанне [+uid+]

Каб актываваць новы пароль, націсніце на наступную спасылку:

[+surl+]

У выпадку поспеху вы можаце выкарыстоўваць наступны пароль для ўваходу:

Пароль: [+pwd+]

Калі вы не запытвалі гэты ліст, ігнаруйце яго.

З павагай,
Адміністратар сайта';

$_lang["system_email_websignup"] = 'Прывітанне [+uid+]

Вось вашы дадзеныя для ўваходу ў [+sname+]:

Імя карыстальніка: [+uid+]
Пароль: [+pwd+]

Пасля ўваходу ў [+sname+] ([+surl+]) вы можаце змяніць свой пароль.

З павагай,
Адміністратар сайта';

$_lang["table_hoverinfo"] = 'Прагледзіце кароткае апісанне функцыі табліцы, наведваючы мышкай на яе назву (не ўсе табліцы маюць <i>каментарыі</i>).';
$_lang["table_prefix"] = 'Прэфікс табліцы';
$_lang["tag"] = 'Тэг';

$_lang["to"] = 'Каму';
$_lang["toggle_fullscreen"] = 'Пераключыць у поўнаэкранны рэжым';
$_lang["tools"] = 'Інструменты';
$_lang["top_howmany_message"] = 'Колькасць элементаў у спісе "Лепшыя..." пры праглядзе справаздач';
$_lang["top_howmany_title"] = 'Колькасць у топе';
$_lang["total"] = 'Усяго';
$_lang["track_visitors_message"] = 'This setting has no effect unless you have a visitor tracking or statistics add-on installed that supports this setting. Logging visits will allow you to view your site\'s website usage statistics.';
$_lang["track_visitors_title"] = 'Log visits (stats)';
$_lang["hide_from_tree_title"] = 'Даччыныя рэсурсы';
$_lang["hide_from_tree_help"] = 'Паказваць даччыныя рэсурсы ў дрэве дакументаў';
$_lang["tree_page_click"] = 'Старонка паводзін';
$_lang["tree_page_click_message"] = 'Паводзіны па змаўчанні пры ўтылізацыі старонкі ў дрэве сайта';
$_lang["use_breadcrumbs"] = 'Паказваць навігацыю';
$_lang["use_breadcrumbs_message"] = 'Паказваць навігацыю падчас стварэння або рэдагавання рэсурсу ў дыспетчары';
$_lang["tree_show_protected"] = 'Паказваць абароненыя старонкі';
$_lang["tree_show_protected_message"] = 'Калі гэта адключана, абароненыя рэсурсы і іх даччыныя не адлюстроўваюцца ў меню дрэва сайта. Гэта састарэлае налада для Evolution CMS.';
$_lang["truncate_table"] = 'Націсніце тут, каб скараціць гэтую табліцу';
$_lang["type"] = 'Тып';
$_lang["udperms_allowroot_message"] = 'Дазволіць стварэнне новых рэсурсаў у карані сайта для карыстальнікаў';
$_lang["udperms_allowroot_title"] = 'Дазволіць root';
$_lang["udperms_message"] = 'Кіраванне доступам да рэсурсаў праз групы карыстальнікаў і групы рэсурсаў';
$_lang["udperms_title"] = 'Выкарыстоўвайце правы доступу';
$_lang["unable_set_link"] = 'Немагчыма ўсталяваць спасылку!';
$_lang["unable_set_parent"] = 'Немагчыма ўсталяваць новага бацькоўскага рэсурсу!';
$_lang["unauthorizedpage_message"] = 'Увядзіце апублікаваны і грамадска даступны ідэнтыфікатар рэсурсу для перанакіравання карыстальнікаў, якія запыталі абаронены/несанкцыянаваны рэсурс';
$_lang["unauthorizedpage_title"] = 'Несанкцыянаваная старонка';
$_lang["unblock_message"] = 'Гэты карыстальнік будзе разблакаваны пасля захавання яго дадзеных';
$_lang["undelete_resource"] = 'Аднаўленне выдаленага рэсурсу';
$_lang["unpublish_date"] = 'Дата скасавання публікацыі';
$_lang["unpublish_events"] = 'Скасаваць публікацыю падзей';
$_lang["unpublish_resource"] = 'Скасаваць публікацыю рэсурсу';
$_lang["untitled_resource"] = 'Рэсурс без назвы';
$_lang["untitled_weblink"] = 'Спасылка без назвы';
$_lang["update_params"] = 'Абнавіць параметры';
$_lang["update_settings_from_language"] = 'Замяніць бягучыя на наступныя налады:';

$_lang["upload_file_too_large"] = 'Памер «%1$s» — %2$s, але файл можа быць не больш за %3$s. Нічога не загружана.';
$_lang["upload_files_too_large"] = 'Агульны памер выбраных файлаў — %1$s, але адна загрузка можа быць не больш за %2$s. Нічога не загружана: выберыце менш файлаў або файлы меншага памеру.';
$_lang["upload_limits_hint"] = 'Да %1$s на файл, %2$s на загрузку.';
$_lang["upload_maxsize_message"] = 'Калі ласка, увядзіце максімальны памер файла, які можна загрузіць праз файлавы менеджэр. Памер загружанага файла павінен быць уведзены ў байтах. <b>УВАГА: загрузка вялікіх файлаў можа заняць вельмі шмат часу!</b>';
$_lang["upload_maxsize_title"] = 'Максімальны памер загрузкі';
$_lang['csrf_token_mismatch'] = 'Тэрмін дзеяння ахоўнага токена скончыўся. Абнавіце старонку і паўтарыце спробу.';
$_lang['csrf_referer_mismatch'] = 'Запыт заблакаваны: браўзер не пацвердзіў, што ён адпраўлены з гэтага сайта.';
$_lang["upload_request_back"] = 'Назад';
$_lang["upload_request_too_large"] = 'Запыт не прыняты: яго памер %1$s, а гэты сервер прымае не больш за %2$s на запыт (PHP post_max_size). Нічога не захавана.';
$_lang["upload_request_too_large_hint"] = 'Загрузіце менш файлаў або файлы меншага памеру, або папрасіце адміністратара павялічыць post_max_size і upload_max_filesize.';
$_lang["uploadable_files_message"] = 'Калі ласка, ўвядзіце спіс файлаў, якія можна загружаць у \'assets/files/\' з дапамогай файлавага браўзера. Укажыце пашырэнні для тыпаў файлаў, карыстаючыся коскамі.';
$_lang["uploadable_files_title"] = 'Тыпы файлаў, якія можна загрузіць';
$_lang["uploadable_flash_message"] = 'Калі ласка, ўвядзіце спіс файлаў, якія можна загружаць у \'assets/flash/\' з дапамогай файлавага браўзера. Укажыце пашырэнні для тыпаў флэш, карыстаючыся коскамі.';
$_lang["uploadable_flash_title"] = 'Загружаныя тыпы Flash';
$_lang["uploadable_images_message"] = 'Калі ласка, ўвядзіце спіс файлаў, якія можна загружаць у \'assets/images/\' з дапамогай файлавага браўзера. Укажыце пашырэнні для тыпаў малюнкаў, карыстаючыся коскамі.';
$_lang["uploadable_images_title"] = 'Тыпы малюнкаў, якія можна загрузіць';
$_lang["uploadable_media_message"] = 'Калі ласка, ўвядзіце спіс файлаў, якія можна загружаць у \'assets/media/\' з дапамогай файлавага браўзера. Укажыце пашырэнні для тыпаў медыя-файлаў, карыстаючыся коскамі.';
$_lang["uploadable_media_title"] = 'Тыпы файлаў, якія можна загрузіць';
$_lang["use_alias_path_message"] = 'Уключэнне гэтай опцыі стварае віртуальны шлях да рэсурсу. Напрыклад, калі рэсурс "child.html" знаходзіцца ў кантэйнерным рэсурсе "parent", то поўны URL-адрас псеўданіма шляху будзе "/parent/child.html".';
$_lang["use_alias_path_title"] = 'Выкарыстоўвайце дружалюбны URL-псеўданім';
$_lang["use_editor_message"] = 'Уключэнне гэтай опцыі дазваляе рэдагаваць тэкставыя рэсурсы з дапамогай тэкставага рэдактара (RTE). Гэты параметр дзейнічае для ўсіх рэсурсаў, але можа быць перавызначаны ў наладах карыстальніка.';
$_lang["use_editor_title"] = 'Уключыць рэдактар';
$_lang["use_global_tabs"] = 'Выкарыстоўвайце глабальныя ўкладкі';

$_lang["valid_hostnames_message"] = 'Дапамажыце прадухіліць эксплойты XSS, якія могуць злоўжываць сістэмнымі наладамі site_url, прадастаўляючы спіс сапраўдных імёнаў хастоў для гэтай устаноўкі, падзелены коскамі. Гэта важна для некаторых тыпаў агульных хастоў або хастоў, даступных непасрэдна праз IP-адрас. Першае імя хоста ў спісе выкарыстоўваецца, калі HTTP_HOST не адпавядае ніводнаму сапраўднаму імені хоста.';
$_lang["valid_hostnames_title"] = 'Сапраўдныя імёны хастоў';
$_lang["validate_referer_message"] = 'Праверце загалоўкі HTTP_REFERER, каб знізіць рызыку падману вашых рэдактараў, дазваляючы выпадковае выкананне ненаўмысных дзеянняў ў дыспетчары, як ахвяра CSRF (Cross Site Request Forgery). Некаторыя канфігурацыі могуць не падтрымліваць гэты параметр, калі сервер не адпраўляе загалоўкі HTTP_REFERER.';
$_lang["validate_referer_title"] = 'Праверыць загалоўкі HTTP_REFERER?';
$_lang["value"] = 'Значэнне';
$_lang["version"] = 'Версія';
$_lang["view"] = 'Прагляд';
$_lang["view_child_resources_in_container"] = 'Прагляд дзяцей';
$_lang["view_log"] = 'Прагляд часопіса';
$_lang["view_logging"] = 'Часопіс дзеянняў';
$_lang["view_sysinfo"] = 'Сістэмная інфармацыя';
$_lang["warning"] = 'Папярэджанне!';
$_lang["warning_not_saved"] = 'Змены, якія вы ўведзілі, яшчэ не захаваныя. Вы можаце заставацца на гэтай старонцы, каб захаваць змены (\'Адмена\'), або пакінуць гэтую старонку і страціць усе зробленыя змены (\'ОК\').';
$_lang["warning_visibility"] = 'Папярэджанні аб віднашэннях';
$_lang["warning_visibility_message"] = 'Кантралюйце віднашэнні папярэджанняў, якія паказваюцца на старонцы прывітання Менеджэра';
$_lang["web_access_permissions"] = 'Правы доступу да вэб-рэсурсаў';
$_lang["web_access_permissions_user_groups"] = 'Групы карыстальнікаў';
$_lang["web_permissions"] = 'Дазволы';
$_lang["web_user_management_msg"] = 'Выберыце карыстальніка для рэдагавання. Карыстальнікі - гэта тыя, якім дазволены ўваход на сайт і ў Менеджэр';
$_lang["web_user_management_title"] = 'Карыстальнікі';
$_lang["web_user_management_select_role"] = 'Усе ролі';
$_lang["web_user_title"] = 'Стварыць/рэдагаваць карыстальніка';
$_lang["web_users"] = 'Карыстальнікі';

$_lang["weblink"] = 'Вэб-спасылка';
$_lang["webpwdreminder_message"] = 'Увядзіце паведамленне, якое будзе адпраўляцца вашым вэб-карыстальнікам кожны раз, калі яны запытваюць новы пароль па электроннай пошце. Кантэнт-менеджэр адправіць паведамленне па электроннай пошце з новым паролем і інфармацыяй аб актывацыі.<br /><b>Заўвага:</b> Наступныя запаўняльнікі замяняюцца Менеджарам кантэнту пры адпраўцы паведамлення: <br />[+sname+] - Назва вашага вэб-сайта, <br />[+saddr+] - Ваш адрас электроннай пошты, <br />[+surl+] - URL-адрас вашага сайта, <br />[+ uid+] - імя або ідэнтыфікатар карыстальніка, <br />[+pwd+] - пароль карыстальніка, <br />[+ufn+] - поўнае імя карыстальніка. <br />[+u_first_name+] - Імя карыстальніка. <br />[+u_last_name+] - Прозвішча карыстальніка. <br />[+u_middle_name+] - імя па бацьку карыстальніка. <br />Пакіньце [+uid+] і [+pwd+] у электронным лісце, інакш імя карыстальніка і пароль не будуць адпраўлены па пошце, і вашы карыстальнікі не будуць ведаць сваё імя карыстальніка і пароль!';
$_lang["webpwdreminder_title"] = 'Вэб-напамін па электроннай пошце';
$_lang["websignupemail_message"] = 'Усталюйце паведамленне электроннай пошты, якое адпраўляецца карыстальнікам пры стварэнні ўліковых запісаў, уключаючы іх імя карыстальніка і пароль. <br /><b>Заўвага:</b> Наступныя запаўняльнікі замяняюцца Менеджарам змесціва пры адпраўцы паведамлення: <br /><br />[+sname+] - назва вашага вэб-сайта, <br />[+saddr+] - ваш вэб-сайт адрас электроннай пошты, <br />[+surl+] - URL вашага сайта, <br />[+uid+] - імя або ідэнтыфікатар карыстальніка, <br />[+pwd+] - пароль карыстальніка, <br />[+ufn+] - поўнае імя карыстальніка. <br />[+u_first_name+] - Імя карыстальніка. <br />[+u_last_name+] - Прозвішча карыстальніка. <br />[+u_middle_name+] - імя па бацьку карыстальніка. <br />Пакіньце [+uid+] і [+pwd+] у электронным лісце, інакш імя карыстальніка і пароль не будуць адпраўлены па пошце, і вашы карыстальнікі не будуць ведаць сваё імя карыстальніка і пароль!';
$_lang["websignupemail_title"] = 'Адрас электроннай пошты для вэб-рэгістрацыі';
$_lang["allow_multiple_emails_title"] = 'Дублікат адраса электроннай пошты вэб-карыстальніка';
$_lang["allow_multiple_emails_message"] = 'Дазваляе вэб-карыстальнікам абагульваць адзін і той жа адрас электроннай пошты ў сітуацыях, калі ўдзельнік можа не мець уласнага адраса электроннай пошты або ёсць толькі адзін сямейны адрас электроннай пошты. <br/>Заўвага: Любы напамін пароляў і рэгістрацыйная логіка павінны ўлічваць гэты параметр, калі ён усталяваны ў "так".';
$_lang["welcome_title"] = 'Сардэчна запрашаем у ваш менеджэр кантэнту Evolution CMS';
$_lang["which_editor_message"] = 'Выберыце рэдактар ​​фарматаванага тэксту (RTE). Вы можаце спампаваць і ўсталяваць дадатковыя RTE са старонкі загрузкі Evolution CMS.';
$_lang["which_editor_title"] = 'Рэдактар ​​для выкарыстання';
$_lang["working"] = 'Працуе...';
$_lang["wrap_lines"] = 'Абкручванне ліній';
$_lang["xhtml_urls_message"] = 'Замяняе сімвалы амперсанда (&) у URL-адрасах, якія ствараюцца Evolution CMS, на праверачны &amp;<!-- -->amp htmlentity';
$_lang["xhtml_urls_title"] = 'URL-адрасы XHTML';
$_lang["yes"] = 'Так';
$_lang["you_got_mail"] = 'Вы атрымалі пошту';

$_lang["yourinfo_message"] = 'У гэтым раздзеле паказваецца інфармацыя пра вас:';
$_lang["yourinfo_previous_login"] = 'Ваш апошні ўваход:';
$_lang["yourinfo_role"] = 'Ваша роля:';
$_lang["yourinfo_title"] = 'Ваша інфармацыя';
$_lang["yourinfo_total_logins"] = 'Агульная колькасць уваходаў:';
$_lang["yourinfo_username"] = 'Вы ўвайшлі як:';

$_lang["a17_error_reporting_title"] = 'Узровень выяўлення памылак у PHP';
$_lang["a17_error_reporting_msg"] = 'Настройце ўзровень выяўлення памылак у PHP.';
$_lang["a17_error_reporting_opt0"] = 'Ігнараваць усе';
$_lang["a17_error_reporting_opt1"] = 'Ігнараваць папярэджанні пра дробны ўзровень увагі (<a href="https://www.google.com/search?q=E_DEPRECATED+E_NOTICE" target="_blank">E_ALL & ~E_NOTICE & ~E_DEPRECATED</a>)';
$_lang["a17_error_reporting_opt2"] = 'Выявіць усе памылкі, акрамя E_NOTICE і E_USER_DEPRECATED';
$_lang["a17_error_reporting_opt99"] = 'Вызначыць усе, акрамя E_USER_DEPRECATED';
$_lang["a17_error_reporting_opt199"] = 'Выявіць усе';

$_lang["pwd_hash_algo_title"] = 'Хэш-алгарытм пароля';
$_lang["pwd_hash_algo_message"] = 'Выберыце алгарытм хэшавання пароля.';

$_lang["enable_bindings_title"] = 'Уключыць каманды @Bindings';
$_lang["enable_bindings_message"] = 'Дазваляе выкананне функцый PHP праз TV @Bindings. Карысна, калі ў вас ёсць карыстальнікі-менеджэры, якія не павінны мець магчымасць ствараць PHP-код, але павінны мець магчымасць ствараць або рэдагаваць TV. Вывад любога TV з @Binding будзе паказаны як "@Bindings адключаны".';
$_lang["enable_filter_title"] = 'Уключыць фільтры';
$_lang["enable_filter_message"] = 'Фільтры дазваляюць маніпуляваць спосабам прадстаўлення або разбору даных у тэгу. Яны дазваляюць змяняць значэнні ўнутры вашых шаблонаў. Гэта аналаг PHx. <a href="https://github.com/modxcms/evolution/issues/623" target="ext_help">Дадатковая інфармацыя</a>'; // todo: зменіць спасылку на дакументацыю
$_lang["enable_filter_phx_warning"] = 'Калі ўбудова PHx уключана, убудованыя фільтры адключаюцца па змаўчанні.';

$_lang["enable_at_syntax_title"] = 'Уключыць <@SYNTAX>';
$_lang["enable_at_syntax_message"] = '<@SYNTAX> (сінтаксіс atmark) - просты і лёгкі сінтаксіс для шаблонаў, прызначаны для зручнага выкарыстання разам з HTML-тэгамі і тэкставым змесцівам.';

$_lang["bkmgr_alert_mkdir"] = 'Немагчыма стварыць файл у каталогу. Калі ласка, праверце дазволы на запіс у [+snapshot_path+]';
$_lang["bkmgr_restore_msg"] = '<p>Табліцы базы дадзеных могуць быць адноўлены з дапамогай файла SQL:</p>';
$_lang["bkmgr_restore_title"] = 'Аднавіць';
$_lang["bkmgr_import_ok"] = 'Аднаўленне з файла SQL выканана паспяхова.';
$_lang["bkmgr_snapshot_ok"] = 'Здымак захаваны паспяхова.';
$_lang['bkmgr_snapshot_queued'] = 'Стварэнне рэзервовай копіі дададзена ў чаргу. Сачыце за выкананнем у sTask; гатовы файл з’явіцца тут.';
$_lang['bkmgr_queue_failed'] = 'Не ўдалося дадаць рэзервовае капіраванне базы даных у чаргу. Праверце выканаўцу задач і журналы.';
$_lang['bkmgr_export_progress'] = 'Экспарт табліц базы даных';
$_lang['bkmgr_compress_progress'] = 'Сцісканне рэзервовай копіі';
$_lang['bkmgr_backup_created'] = 'Рэзервовая копія створана';
$_lang['bkmgr_original_size'] = 'Да сціскання';
$_lang["bkmgr_run_sql_file_label"] = 'Выканаць з файла SQL';
$_lang["bkmgr_run_sql_direct_label"] = 'Прамое выкананне каманд SQL';
$_lang["bkmgr_run_sql_submit"] = 'Выканаць аднаўленне';
$_lang["bkmgr_run_sql_result"] = 'Вынік';
$_lang["bkmgr_snapshot_title"] = 'Захаванне і аднаўленне здымка';
$_lang["bkmgr_snapshot_msg"] = '<p>Змесціва базы дадзеных захоўваецца ў каталогу сервера і можа быць адноўлена адтуль. <br />Размяшчэнне: /assets/backup/</p>';
$_lang["bkmgr_snapshot_submit"] = 'Зрабіць здымак';
$_lang["bkmgr_snapshot_list_title"] = 'Спіс здымкаў';
$_lang["bkmgr_restore_submit"] = 'Аднавіць гэтыя даныя';
$_lang["bkmgr_restore_confirm"] = 'Вы ўпэўнены, што хочаце аднавіць рэзервовую копію з файла [+file+]?';
$_lang["bkmgr_snapshot_nothing"] = 'Няма даступных здымкаў';

$_lang["files.dynamic.php1"] = 'Новы файл';
$_lang["files.dynamic.php2"] = 'Гэты каталог не можа быць адлюстраваны.';
$_lang["files.dynamic.php3"] = 'Праблема ў назве файла.';
$_lang["files.dynamic.php4"] = 'Тэкставы файл створаны.';
$_lang["files.dynamic.php5"] = 'Файл не можа быць дубляваны.';
$_lang["files.dynamic.php6"] = 'Не ўдалося перайменаваць файл або каталог.';
$_lang["files_dynamic_new_folder_name"] = 'Увядзіце новую назву каталога:';
$_lang["files_dynamic_copy_folder_name"] = 'Увядзіце назву для копіі каталога:';
$_lang["files_dynamic_new_file_name"] = 'Увядзіце новае імя файла:';
$_lang["not_readable_dir"] = 'Немагчыма прачытаць гэты каталог.';
$_lang["confirm_delete_dir"] = 'Вы ўпэўнены, што хочаце выдаліць каталог?';
$_lang["confirm_delete_dir_recursive"] = 'Вы ўпэўнены, што хочаце выдаліць гэты каталог?\n\nУсе файлы ў гэтым каталогу таксама будуць выдалены.';

$_lang["make_folders_title"] = 'Заканчвайце URL кантэйнера касой рысай';
$_lang["make_folders_message"] = 'Дадайце касую рысу ў канцы да рэсурсаў, якія ўсталяваны ў якасці кантэйнераў пры выкарыстанні дружалюбных URL.';

$_lang["check_files_onlogin_title"] = 'Праверка асноўных файлаў пры ўваходзе';
$_lang["check_files_onlogin_message"] = 'Пры ўключэнні гэтай опцыі важныя сістэмныя файлы будуць правярацца на мадыфікацыі, характэрныя для нападаў на вэб-сайты па сцэнарыю. Хоць гэта не з\'яўляецца надзейнай гарантыяй, гэта можа папярэдзіць вас аб узламаным файле і вэб-сайце Evolution CMS.';

$_lang["configcheck_sysfiles_mod"] = 'Важныя сістэмныя файлы былі зменены.';
$_lang["configcheck_sysfiles_mod_msg"] = 'Вы настроілі Evolution CMS для праверкі важных сістэмных файлаў на наяўнасць магчымых атак сцэнарыяў вэб-сайтаў. Гэта папярэджанне не абавязкова азначае, што ваш сайт быў скампраметаваны, аднак вам варта праглядзець файлы, якія былі зменены ў вашай ўсталёўцы (усталяваны ў Канфігурацыі сістэмы -> Карыстальнік -> Правяраць асноўныя файлы пры ўваходзе). Калі вы выявіце, што вашы файлы не былі зменены або змены былі ўнесены адміністратарамі сайта, перайдзіце ў раздзел «Канфігурацыя сістэмы» і націсніце «Захаваць змены», каб адхіліць гэта паведамленне. Змены знойдзены ў наступных файлах:';

$_lang['email_method_title'] = 'Метад адпраўкі пошты';
$_lang['email_method_mail'] = 'Функцыя PHP mail().';
$_lang['email_method_smtp'] = 'Сервер SMTP';
$_lang['email_method_message'] = 'Спосаб адпраўкі сістэмных лістоў. «Функцыя PHP mail()» перадае ліст лакальнай паштовай праграме сервера і не патрабуе дадатковай наладкі. «Сервер SMTP» адпраўляе праз знешні SMTP-сервер, наладжаны ніжэй, і гэта адзіны рэжым, у якім аўтаматычны выбар адпраўніка можа выкарыстаць імя карыстальніка SMTP.';
$_lang['smtp_auth_title'] = 'Аўтэнтыфікацыя SMTP';
$_lang['smtp_autotls_title'] = 'Аўтаматычны TLS для SMTP';
$_lang['smtp_verify_peer_title'] = 'Verify SMTP certificate';
$_lang['smtp_verify_peer_message'] = 'Validates the SMTP server certificate and host name. Disable only temporarily because this weakens connection security.';
$_lang['smtp_host_title'] = 'Хост SMTP';
$_lang['smtp_secure_title'] = 'Шыфраванне SMTP';
$_lang['smtp_username_title'] = 'Імя карыстальніка SMTP';
$_lang['smtp_password_title'] = 'Пароль SMTP';
$_lang['smtp_port_title'] = 'Порт SMTP';

$_lang["setting_resource_tree_node_name"] = 'Імя для адлюстравання ў дрэве рэсурсаў';
$_lang["setting_resource_tree_node_name_desc"] = 'Абярыце поле рэсурсу, якое будзе адлюстроўвацца як імя рэсурсу ў дрэве рэсурсаў. Па змаўчанні выкарыстоўваецца pagetitle.';
$_lang["setting_resource_tree_node_name_desc_add"] = 'Заўвага: пачынаючы з версіі Evolution CMS 1.1, вы можаце змяніць адлюстраванае імя ў наладках сартавання дрэва рэсурсаў. Гэты параметр выкарыстоўваецца, калі для адлюстравання імя ў дрэве рэсурсаў усталявана значэнне "Па змаўчанні".';

$_lang["resource_opt_alvisibled"] = 'Выкарыстоўваць бягучы псеўданім у шляху';
$_lang["resource_opt_alvisibled_help"] = 'Псеўданім гэтага рэсурсу будзе выкарыстоўвацца ў дружалюбным URL-адрасе';
$_lang['resource_opt_is_published'] = 'Апублікавана';
$_lang["docid_incrmnt_method_title"] = 'Спосаб дадання ID рэсурсу';
$_lang["docid_incrmnt_method_0"] = 'DB аўтаінкрэмент';
$_lang["docid_incrmnt_method_1"] = 'Мінімальны прапушчаны ID';
$_lang["docid_incrmnt_method_2"] = 'Максімальны ID + 1';

$_lang["enable_cache_title"] = 'Кэшаванне дакументаў';
$_lang["disable_chunk_cache_title"] = 'Адключыць кэшаванне чанкаў';
$_lang["disable_snippet_cache_title"] = 'Адключыць кэшаванне сніпетаў';
$_lang["disable_plugins_cache_title"] = 'Адключыць кэшаванне плагінаў';
$_lang["disabled_at_login"] = 'Адключана пры ўваходзе';

$_lang["cache_type_title"] = 'Тып кэшавання дакументаў';
$_lang["cache_type_1"] = 'Кэш заснаваны толькі на ідэнтыфікатары рэсурсу (стандарт)';
$_lang["cache_type_2"] = 'Кэш заснаваны на параметрах ідэнтыфікатара рэсурсу і $_GET';
$_lang["html_comment_title"] = 'HTML-каментар';
$_lang["html_comment_message"] = 'Спіс тыпаў элементаў праз коску для абгортвання HTML-каментарамі ў зыходным кодзе старонкі: <b>snippets</b>, <b>chunks</b>, <b>tvs</b>, <b>snippetParams</b>';
$_lang["seostrict_title"] = 'Выкарыстоўваць строгія SEO-URL';
$_lang["seostrict_message"] = 'Захоўвае выкарыстанне строгіх URL-адрасоў для прадухілення дублявання кантэнту (пры неабходнасці)';
$_lang["aliaslistingfolder_title"] = 'Выкарыстоўваць AliasListing толькі для каталогаў';
$_lang["full_aliaslisting_title"] = 'Адключыць AliasListing для ўсіх рэсурсаў';
$_lang["aliaslistingfolder_message"] = 'Памяншае спажыванне памяці пры вялікай колькасці рэсурсаў';

$_lang["alias_listing_title"] = 'Выкарыстоўваць кэш AliasListing';
$_lang["alias_listing_message"] = 'Кэшаванне спісаў псеўданімаў рэсурсаў варта адключыць, калі сайт мае вялікую колькасць рэсурсаў. "Адключана" памяншае выкарыстанне памяці, калі сайт мае шмат рэсурсаў.';
$_lang["alias_listing_disabled"] = 'Адключана';
$_lang["alias_listing_folders"] = 'Толькі для каталогаў';
$_lang["alias_listing_enabled"] = 'Уключана';

$_lang["settings_friendlyurls_alert"] = 'Для выкарыстання функцыі Friendly URL неабходна перайменаваць файл ht.access у каталогу ўстаноўкі Evolution CMS на .htaccess.';
$_lang["settings_friendlyurls_alert2"] = 'Так як Evolution CMS была ўсталявана ў падкаталог, неабходна змяніць змесціва файла .htaccess.';

$_lang["mutate_settings.dynamic.php6"] = 'Апавяшчаць па электроннай пошце аб памылках Evolution CMS';
$_lang["mutate_settings.dynamic.php7"] = 'Не апавяшчаць';
$_lang["mutate_settings.dynamic.php8"] = 'Спіс памылак будзе адпраўлены [(emailsender)] ([+emailsender+]), калі ў Evolution CMS будзе знойдзена памылка. Падрабязнасці памылкі можна прагледзець у журнале падзей Evolution CMS.';

$_lang["error_no_privileges"] = "У вас недастаткова праваў для гэтага дзеяння!";
$_lang["error_no_optimise_tablename"] = "Табліца для аптымізацыі не знойдзена ў запыце!";
$_lang["error_no_truncate_tablename"] = "Табліца для ачысткі не знойдзена ў запыце!";
$_lang["error_double_action"] = "Дубліроўанае дзеянне (АТРЫМАЦЬ І ПУБЛІКАВАЦЬ)!";
$_lang["error_no_id"] = "ID не перададзены ў запыце!";
$_lang["error_id_nan"] = "ID, перададзены ў запыце, - не ўласцівы лік!";
$_lang["error_parent_deleted"] = "Памылка: бацькоўскі рэсурс быў выдалены!";
$_lang["error_no_parent"] = "Немагчыма знайсці назву бацькоўскага дакумента!";
$_lang["error_many_results"] = "Занадта шмат вынікаў вярнула база дадзеных!";
$_lang["error_no_results"] = "Няма вынікаў, вярнутых з базы дадзеных!";
$_lang["error_no_user_selected"] = "Не выбраны карыстальнік для атрымальніка гэтага паведамлення!";
$_lang["error_no_group_selected"] = "Не выбрана група для атрымальніка гэтага паведамлення!";
$_lang["error_movedocument1"] = "Дакумент не можа быць сваім жа бацькам!";
$_lang["error_movedocument2"] = "Ідэнтыфікатар дакумента не перададзены ў запыце!";
$_lang["error_movedocument3"] = "Не ўказаны новы бацькоўскі рэсурс ў запыце!";
$_lang["error_internet_connection"] = "Сервер недаступны. Праверце злучэнне з Інтэрнэтам!";

$_lang["login_processor_unknown_user"] = "Уведзены няправільны лагін або пароль!";
$_lang["login_processor_wrong_password"] = "Уведзены няправільны лагін або пароль!";
$_lang["login_processor_password_recovery"] = 'Пароль гэтага ўліковага запісу захаваны ў фармаце, які немагчыма праверыць. Спасылка для ўстаноўкі новага пароля адпраўлена на e-mail уліковага запісу.';
$_lang["login_processor_hash_expired"] = 'Спасылка для аднаўлення пароля больш не дзейнічае. Запытайце новую.';
$_lang["login_processor_throttled"] = 'Занадта шмат спроб уваходу. Паўтарыце праз :seconds с.';
$_lang["login_processor_many_failed_logins"] = "З-за занадта вялікай колькасці няўдалых уваходаў вы былі заблакіраваны!";
$_lang["login_processor_verified"] = "Патрабуецца праверка карыстальніка!";
$_lang["login_processor_blocked1"] = "Вы заблакіраваны і не можаце ўвайсці!";
$_lang["login_processor_blocked2"] = "Вы заблакіраваны і не можаце ўвайсці! Калі ласка, паспрабуйце зноў пазней.";
$_lang["login_processor_blocked3"] = "Вы аўтаматычна заблакіраваны пасля вызначанай даты, і вы больш не можаце ўвайсці!";
$_lang["login_processor_bad_code"] = "Код бяспекі, які вы ўвялі, не спраўдзіўся! Калі ласка, паспрабуйце ўвайсці яшчэ раз!";
$_lang["login_processor_remotehost_ip"] = "Імя вашага хоста не паказвае на ваш IP!";
$_lang["login_processor_remote_ip"] = "Вам не дазволена ўвайсці з гэтага месца.";
$_lang["login_processor_date"] = "Вам не дазволена ўвайсці ў гэты час. Калі ласка, паспрабуйце зноў пазней.";
$_lang["login_processor_captcha_config"] = "Captcha наладжана няправільна.";

$_lang["dp_dayNames"] = "[\"Нядзеля\", \"Панядзелак\", \"Аўторак\", \"Серада\", \"Чацвер\", \"Пятніца\", \"Субота\"]";
$_lang["dp_monthNames"] = "['Студзень', 'Люты', 'Сакавік', 'Красавік', 'Травень', 'Чэрвень', 'Ліпень', 'Жнівень', 'Верасень', 'Кастрычнік', 'Лістапад', 'Снежань']";
$_lang["dp_startDay"] = "1";

$_lang["check_all"] = "Выбраць усё";
$_lang["check_none"] = "Не выбіраць нічога";
$_lang["check_toggle"] = "Пераключыць выбар";

$_lang["version_notices"] = "Паведамленні аб версіях";

$_lang["em_button_shift"] = "(Націсніце Shift і левую кнопку мышы, каб адкрыць некалькі вокнаў)";

$_lang["reset_sysfiles_checksum_button"] = "Скінуць кантрольныя сумы";
$_lang["reset_sysfiles_checksum_alert"] = "Вы ўпэўнены, што хочаце скінуць кантрольныя сумы сістэмных файлаў?";

$_lang["file_browser_disabled_msg"] = "Функцыя агляду файлаў не ўключана.";
$_lang["which_browser_default_title"] = "Праглядальнік файлаў па-змаўчанні";
$_lang["which_browser_default_msg"] = "Выберыце праглядальнік файлаў па-змаўчанні. У наладах карыстальніка вы можаце выбраць свой уласны праглядальнік для кожнага карыстальніка або застаўце па-змаўчанні.";
$_lang["which_browser_title"] = "Праглядальнік файлаў";
$_lang["which_browser_msg"] = "Выберыце свой уласны праглядальнік файлаў для гэтага карыстальніка. Каб выкарыстоўваць сістэмны праглядальнік па-змаўчанні, пакіньце \"Па змаўчанні\".";
$_lang["option_default"] = "Па змаўчанні";
$_lang["position"] = "Пазіцыя";
$_lang["are_you_sure"] = "Вы ўпэўнены?";

$_lang['evo_downloads_title'] = "Спампаваць Evolution CMS";
$_lang['help_translating_title'] = "Дапамажыце перакласці Evolution CMS";
$_lang['download'] = "Спампаваць";
$_lang['downloads'] = "Загрузкі";
$_lang["previous_releases"] = "Папярэднія выпускі";
$_lang["extras"] = "Дадаткова";

$_lang["display_locks"] = "Заблакаванне экрану";
$_lang["role_display_locks"] = "Заблакаванне экрану";
$_lang["session_timeout"] = "Час ачаквання сеансу";
$_lang["session_timeout_msg"] = "Evolution CMS будзе пінгаваць сервер у адпаведнасці з параметрам «Часавы перыяд праверкі падключэння». Калі апошні пінг перавышае гэты параметр, звязаны сеанс будзе лічыцца несапраўдным, і ўсе звязаныя блакавкі будуць аўтаматычна выдаленыя. Задайце значэнне ў хвілінах (>2 хвіліны, па змаўчанні 15 хвілін).";
$_lang["unlock_element_id_warning"] = "Вы ўпэўненыя, што хочаце разблакіраваць гэты [+element_type+] (ID [+id+])?";
$_lang["lock_element_type_1"] = "Шаблон";
$_lang["lock_element_type_2"] = "Шаблон-зменная";
$_lang["lock_element_type_3"] = "Чанк";
$_lang["lock_element_type_4"] = "Фрагмент";
$_lang["lock_element_type_5"] = "Плагін";
$_lang["lock_element_type_6"] = "Модуль";
$_lang["lock_element_type_7"] = "Рэсурс";
$_lang["lock_element_type_8"] = "Роля";
$_lang["lock_element_editing"] = "Вы рэдагуеце гэты [+element_type+] з часу [+lasthit_df+]";
$_lang["lock_element_locked_by"] = "Гэты [+element_type+] заблакіраваны карыстальнікам [+username+] з часу [+lasthit_df+]";

$_lang["minifyphp_incache_title"] = 'Мініфікацыя PHP-коду ў кэшы сайта';
$_lang["minifyphp_incache_message"] = 'Аптымізуйце PHP-код (сніпеты і плагіны) і захавайце ў файле кэша сайта. Падрабязнасці ў <a href="https://github.com/modxcms/evolution/issues/938" target="_blank">#938</a>.';

$_lang["logout_reminder_msg"] = "Памятайце: на [дата] здаецца, што вы забылі выйсці з сістэмы. Калі ласка, у будучыні не забывайце рабіць гэта пасля завяршэння працы.";

$_lang["allow_eval_title"] = "Дазвол на выкананне PHP-кода ў вызовах сніпетаў";
$_lang["allow_eval_msg"] = "Для распрацоўкі: выкарыстоўвайце \$modx-&gt;safeEval().";
$_lang["allow_eval_with_scan"] = "Выконваць толькі дазволеныя функцыі";
$_lang["allow_eval_with_scan_at_post"] = "Выканаць ўсё, але ў POST толькі дазволеныя функцыі";
$_lang["allow_eval_everytime_eval"] = "Неабмежавана (выкарыстоўвайце толькі для адладкі)";
$_lang["allow_eval_dont_eval"] = "Не дазваляць выкананне ўсіх функцый";

$_lang["safe_functions_at_eval_title"] = "Функцыі для eval";
$_lang["safe_functions_at_eval_msg"] = "Спіс функцый, якія могуць быць вызваны ў eval";

$_lang["multiple_sessions_msg"] = "Інфармацыя: для карыстальніка <b>[+username+]</b> знойдзена некалькі актыўных сеансаў (усяго [+total+]).";
$_lang["iconv_not_available"] = "Важна ўсталяваць або уключаць пашырэнне iconv. Калі ласка, звярніцеся да хостынг-праўцы, калі вы не ведаеце, як гэта зрабіць.";

$_lang["cm_create_new_category"] = "Стварыць новую катэгорыю";
$_lang["cm_category_name"] = "Назва катэгорыі";
$_lang["cm_category_position"] = "Пазіцыя катэгорыі";
$_lang["cm_no_x_assigned"] = "%s не прызначаны";
$_lang["cm_save_categorization"] = "Захаваць катэгарызацыю";
$_lang["cm_update_categories"] = "Абнавіць катэгорыі";
$_lang["cm_assigned_elements"] = "Прызначаныя элементы";
$_lang["cm_edit_name"] = "Рэдагаваць імя";
$_lang["cm_mark_for_deletion"] = "Пазначыць на выдаленне";
$_lang["cm_delete_now"] = "Выдаліць зараз";
$_lang["cm_delete_element_x_now"] = "Выдаліць элемент \"%s\" зараз.";
$_lang["cm_select_element_group"] = "Выберыце групу элементаў";
$_lang["cm_global_messages"] = "Глабальныя паведамленні";
$_lang["cm_add_new_category"] = "Дадаць новую катэгорыю";
$_lang["cm_edit_categories"] = "Рэдагаваць катэгорыі";
$_lang["cm_sort_categories"] = "Сартаваць катэгорыі";
$_lang["cm_categorize_elements"] = "Катэгарызаваць элементы";
$_lang["cm_translation"] = "Пераклад";
$_lang["cm_translations"] = "Пераклады";
$_lang["cm_categorize_x"] = "Катэгарызаваць <span class=\"highlight\">%s</span>";
$_lang["cm_unknown_error"] = "Паўстана невядомая памылка.";
$_lang["cm_x_assigned_to_category_y"] = "<span class=\"highlight\">%s(%s)</span> быў прызначаны да катэгорыі <span class=\"highlight\">%s(%s)</span>";
$_lang["cm_no_categorization"] = "Няма катэгарызацыі.";
$_lang["cm_no_changes"] = "Няма патрэбы ў зменах, таму нічога не было зменена.";
$_lang["cm_x_changes_made"] = "Зробленае змены: <span class=\"highlight\">%s</span>";
$_lang["cm_enter_name_for_category"] = "Калі ласка, увядзіце назву для новай катэгорыі.";
$_lang["cm_category_x_exists"] = "Катэгорыя <span class=\"highlight\">%s</span> ужо існуе.";
$_lang["cm_category_x_saved_at_position_y"] = "Новая катэгорыя <span class=\"highlight\">%s</span> была захавана ў пазіцыі <span class=\"highlight\">%s</span>.";
$_lang["cm_category_x_moved_to_position_y"] = "Катэгорыя <span class=\"highlight\">%s</span> была перамешчана ў пазіцыю <span class=\"highlight\">%s</span>";
$_lang["cm_category_x_deleted"] = "Катэгорыя <span class=\"highlight\">%s</span> была выдалена";
$_lang["cm_category_x_renamed_to_y"] = "Катэгорыя <span class=\"highlight\">%s</span> была перайменавана ў <span class=\"highlight\">%s</span>";
$_lang["cm_translation_for_x_empty"] = "Пераклад для <span class=\"highlight\">%s</span> быў пусты";
$_lang["cm_translation_for_x_to_y_success"] = "Пераклад для <span class=\"highlight\">%s</span> на <span class=\"highlight\">%s</span> паспяхова захаваны";
$_lang["cm_save_new_sorting"] = "Захаваць новае сартаванне";
$_lang["cm_translate_phrases"] = "Перакладзіце фразы";
$_lang["cm_translate_module_phrases"] = "Перакладзіце фразы модуля";
$_lang["cm_native_phrase"] = "Мацёрыя фразы";

$_lang["btn_view_options"] = 'Опцыі прагляду';
$_lang["view_options_msg"] = 'Адлюстроўка і спіс элементаў можа быць наладжаны з дапамогай кнопкі "Опцыі прагляду". Налады захоўваюцца і абнаўляюцца для кожнага браўзера з дапамогай localStorage HTML5.';
$_lang["viewopts_title"] = 'Опцыі прагляду';
$_lang["viewopts_cb_buttons"] = 'Кнопкі';
$_lang["viewopts_cb_descriptions"] = 'Апісанні';
$_lang["viewopts_cb_icons"] = 'Значкі';
$_lang["viewopts_radio_list"] = 'Спіс';
$_lang["viewopts_radio_inline"] = 'У радку';
$_lang["viewopts_radio_flex"] = 'Флекс';
$_lang["viewopts_fontsize"] = 'Памер шрыфта';
$_lang["viewopts_cb_alltabs"] = 'Усе ўкладкі';

$_lang['email_sender_method'] = 'Метад адправніка паведамленняў';
$_lang['auto'] = 'Аўтаматычна';
$_lang['use_emailsender'] = 'Выкарыстоўвайце значэнне [(emailsender)].';
$_lang['email_sender_method_message'] = '«Аўтаматычна»: калі выбраны SMTP і імя карыстальніка SMTP — карэктны email-адрас, ён выкарыстоўваецца і як адрас From, і як адпраўнік канверта. Інакш для From выкарыстоўваецца [(emailsender)], а адпраўнік канверта застаецца на ранейшай аўтаматычнай апрацоўцы транспарту. «Выкарыстоўвайце значэнне [(emailsender)]» прымусова задае гэты адрас і для From, і для адпраўніка канверта.';

$_lang['login_form_position_title'] = 'Пазіцыя формы ўваходу';
$_lang['login_form_position_left'] = 'Злева';
$_lang['login_form_position_center'] = 'Па цэнтры';
$_lang['login_form_position_right'] = 'Справа';
$_lang["login_form_style"] = 'Стыль формы ўваходу:';
$_lang["login_form_style_dark"] = 'Цёмны';
$_lang["login_form_style_light"] = 'Светлы';
$_lang['login_logo_title'] = 'Выява лагатыпа на старонцы ўваходу';
$_lang['login_logo_message'] = 'Рэкамендаваная шырыня выявы лагатыпа для старонкі ўваходу: 360 пікселяў, уводзьце .png';
$_lang['login_bg_title'] = 'Фонавы малюнак старонкі ўваходу';
$_lang['login_bg_message'] = 'Рэкамендаваная шырыня фонавага малюнка для старонкі ўваходу: 1920 пікселяў';

$_lang['manager_menu_position_title'] = 'Пазіцыя галоўнага меню';
$_lang['manager_menu_position_top'] = 'Уверху';
$_lang['manager_menu_position_left'] = 'Злева';

$_lang['invalid_event_response'] = 'Гэтая падзея мае няправільны вывад';

$_lang['chunk_processor'] = 'Клас апрацоўкі чанкаў';

$_lang["permission_title"] = 'Дазвол на стварэнне/рэдагаванне';
$_lang["groups_permission_title"] = 'Стварэнне / рэдагаванне катэгорыі';
$_lang["lang_key_desc"] = 'Мова ключа з масіва $_lang';
$_lang["key_desc"] = 'Ключ для праверанага дазволу';

$_lang["setting_from_file"] = '<strong class="text-danger">Значэнне параметра вызначана ў core/custom/config/cms/settings</strong>';
$_lang['disable'] = 'Адключыць';
$_lang['enable'] = 'Уключыць';

$_lang["file_groups_saved"] = 'Правы доступу захаваны.';
$_lang["file_groups_edit"] = 'Рэдагаваць правы доступу';
$_lang["files_groups"] = 'Групы рэсурсаў:';
$_lang["access_permissions_file_message"] = 'Выберыце, да якіх Груп рэсурсаў належыць гэты файл:';
$_lang["access_permissions_dir_message"] = 'Выберыце, да якіх Груп рэсурсаў належыць гэты каталог:';
$_lang["all_file_groups"] = 'Усе групы рэсурсаў (Публічныя)';

$_lang['eventlog_mail_sent'] = 'Электронны ліст адпраўлены';
$_lang['eventlog_system_user'] = 'Сістэма';
$_lang['mail_test_title'] = 'Тэставае паштовае паведамленне';
$_lang['mail_test_destination'] = 'Email атрымальніка';
$_lang['mail_test_send'] = 'Адправіць тэст';
$_lang['mail_test_help'] = 'Адпраўляе адно паведамленне праз бягучы захаваны паштовы метад і яго налады. Змены на гэтай старонцы не захоўваюцца.';
$_lang['mail_test_subject'] = 'Тэставае паведамленне на :destination з сайта :site';
$_lang['mail_test_automated_note'] = 'Гэта аўтаматычнае тэставае паведамленне. Адказ не патрабуецца.';
$_lang['mail_test_body'] = "Гэта тэставае паштовае паведамленне з сайта :site.\nПаштовы метад: :method\nЧас адпраўкі: :time";
$_lang['mail_test_success'] = 'Паштовая сістэма прыняла тэставае паведамленне праз :method.';
$_lang['mail_test_method_mail'] = 'PHP mail()';
$_lang['mail_test_method_smtp'] = 'SMTP';
$_lang['mail_test_invalid_destination'] = 'Увядзіце карэктны email-адрас атрымальніка.';
$_lang['mail_test_method_not_allowed'] = 'Тэст пошты прымае толькі POST-запыты.';
$_lang['mail_test_unsupported_method'] = 'Бягучы захаваны паштовы метад немагчыма праверыць.';
$_lang['mail_test_debug_mode'] = 'PHP mail() немагчыма праверыць, пакуль уключаны рэжым адладкі Evolution CMS.';
$_lang['mail_test_csrf_error'] = 'Тэрмін дзеяння ахоўнага токена скончыўся. Абнавіце старонку і паўтарыце спробу.';
$_lang['mail_test_error'] = 'Не ўдалося адправіць тэставае паведамленне праз бягучы захаваны паштовы метад.';
$_lang['mail_test_error_connection'] = 'Не ўдалося падключыцца да наладжанага SMTP-сервера.';
$_lang['mail_test_error_authentication'] = 'SMTP-сервер адхіліў аўтэнтыфікацыю.';
$_lang['mail_test_error_encryption'] = 'Не ўдалося ўсталяваць бяспечнае SMTP-злучэнне.';
$_lang['mail_test_error_certificate_expired'] = 'The SMTP TLS certificate has expired. It expired on :date.';
$_lang['mail_test_error_recipient'] = 'SMTP-сервер адхіліў адрас атрымальніка.';

$_lang['time_unit_day_short'] = 'д';
$_lang['time_unit_hour_short'] = 'г';
$_lang['time_unit_minute_short'] = 'хв';
$_lang['time_unit_second_short'] = 'с';
$_lang['php_vulnerable_composer'] = 'Composer адмовіўся змяняць пакеты: roave/security-advisories блакуе версію PHP, якую выкарыстоўвае Composer (:version). Праверце, з якім PHP запускаецца Composer, і наладу config.platform.php. Выкарыстайце PHP :fixed або навейшую версію і паўтарыце спробу.';
$_lang['php_vulnerable_composer_no_fix'] = 'Composer адмовіўся змяняць пакеты: roave/security-advisories блакуе версію PHP, якую выкарыстоўвае Composer (:version). Праверце, з якім PHP запускаецца Composer, і наладу config.platform.php. Выкарыстайце версію PHP, якая падтрымліваецца і не выклікае гэтага канфлікту, і паўтарыце спробу.';

return $_lang;

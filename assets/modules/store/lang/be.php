<?php
/*
 * Keys missing here are shown in English: StoreContextService::loadLanguage()
 * loads en.php first and this file on top of it.
 */

/* Installation by file-upload */
$_Lang['install_file_artifact_queued'] = 'Composer-пакет %1$s %2$s пастаўлены ў чаргу на ўсталяванне як сістэмная задача #%3$s. Планавальнік усталюе яго з запампаванага архіва.';
$_Lang['install_file_artifact_no_version'] = 'Архіў змяшчае Composer-пакет %1$s, але без версіі. Дадайце "version" у яго composer.json або пазначце версію ў назве файла, напрыклад %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'Не атрымалася паставіць Composer-пакет %1$s у чаргу: %2$s';
$_Lang['install_file_artifact_invalid'] = 'Архіў падобны на Composer-пакет, але %1$s не з\'яўляецца карэктным JSON з назвай пакета "name". Нічога не ўсталявана.';

$_Lang['more'] = 'Падрабязней';
$_Lang['check_updates'] = 'Праверыць абнаўленні';
$_Lang['check_updates_title'] = 'Шукаць новыя версіі Evolution CMS і дапаўненняў зараз, не чакаючы штодзённай праверкі';
$_Lang['check_updates_done'] = 'Звесткі пра абнаўленні абноўлены: у спісе пакетаў паказаны найноўшыя версіі. Адкрыйце галоўную старонку, каб убачыць версію сістэмы і састарэлыя дапаўненні:';
$_Lang['check_updates_dashboard'] = 'Галоўная';
$_Lang['check_updates_partial'] = 'Звесткі пра абнаўленні абноўлены, але каталог пакетаў не ўдалося атрымаць або захаваць: спіс ніжэй можа быць састарэлым. Адкрыйце галоўную старонку, каб убачыць версію сістэмы і састарэлыя дапаўненні:';
$_Lang['check_updates_failed'] = 'Не ўдалося праверыць абнаўленні. Паспрабуйце пазней.';
$_Lang['system_task_remedy_title'] = 'Пакет не ўсталяваны. Вы можаце дазволіць тое, што яму патрэбна:';
$_Lang['system_task_remedy_replace'] = 'Выдаліць {package}: яго нельга ўсталяваць разам з новым пакетам. Яго налады і даныя застануцца.';
$_Lang['system_task_remedy_all_dependencies'] = 'Змяніць усталяваныя пакеты, версіі якіх зафіксаваны (--with-all-dependencies). Сярод іх могуць быць і пакеты самой Evolution CMS.';
$_Lang['system_task_remedy_changes'] = 'Акрамя самога пакета, Composer зменіць:';
$_Lang['system_task_remedy_allow'] = 'Дазволіць і ўсталяваць';

<?php
/*
 * Keys missing here are shown in English: StoreContextService::loadLanguage()
 * loads en.php first and this file on top of it.
 */

/* Installation by file-upload */
$_Lang['install_file_artifact_queued'] = 'Composer paketi %1$s %2$s sistem tapşırığı #%3$s kimi quraşdırma növbəsinə əlavə edildi. Planlayıcı onu yüklənmiş arxivdən quraşdıracaq.';
$_Lang['install_file_artifact_no_version'] = 'Arxivdə Composer paketi %1$s var, lakin versiyası yoxdur. Onun composer.json faylına "version" əlavə edin və ya versiyanı fayl adında göstərin, məsələn %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'Composer paketi %1$s növbəyə əlavə edilə bilmədi: %2$s';
$_Lang['install_file_artifact_invalid'] = 'Arxiv Composer paketinə bənzəyir, lakin %1$s paket adı "name" olan düzgün JSON deyil. Heç nə quraşdırılmadı.';

$_Lang['more'] = 'Ətraflı';
$_Lang['check_updates'] = 'Yeniləmələri yoxla';
$_Lang['check_updates_title'] = 'Evolution CMS və əlavələrin yeni versiyalarını gündəlik yoxlamanı gözləmədən indi axtarın';
$_Lang['check_updates_done'] = 'Yeniləmə məlumatı yeniləndi: paket siyahısı ən yeni versiyaları göstərir. Sistem versiyasını və köhnəlmiş əlavələri görmək üçün idarəetmə panelini açın:';
$_Lang['check_updates_dashboard'] = 'İdarəetmə paneli';
$_Lang['check_updates_partial'] = 'Yeniləmə məlumatı yeniləndi, lakin paket kataloqunu almaq və ya saxlamaq mümkün olmadı: aşağıdakı siyahı köhnəlmiş ola bilər. Sistem versiyasını və köhnəlmiş əlavələri görmək üçün idarəetmə panelini açın:';
$_Lang['check_updates_failed'] = 'Yeniləmələri yoxlamaq mümkün olmadı. Sonra yenidən cəhd edin.';
$_Lang['system_task_remedy_title'] = 'Paket quraşdırılmadı. Onun tələb etdiklərinə icazə verə bilərsiniz:';
$_Lang['system_task_remedy_replace'] = '{package} paketini silmək: onu yeni paketlə birlikdə quraşdırmaq olmaz. Parametrləri və məlumatları qalır.';
$_Lang['system_task_remedy_all_dependencies'] = 'Versiyaları kilidlənmiş quraşdırılmış paketləri dəyişmək (--with-all-dependencies). Bura Evolution CMS sisteminin öz paketləri də daxil ola bilər.';
$_Lang['system_task_remedy_changes'] = 'Paketin özündən başqa, Composer bunları dəyişəcək:';
$_Lang['system_task_remedy_allow'] = 'İcazə ver və quraşdır';

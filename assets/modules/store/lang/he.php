<?php
/*
 * Keys missing here are shown in English: StoreContextService::loadLanguage()
 * loads en.php first and this file on top of it.
 */

/* Installation by file-upload */
$_Lang['install_file_artifact_queued'] = 'חבילת Composer %1$s %2$s נוספה לתור ההתקנה כמשימת מערכת #%3$s. המתזמן יתקין אותה מהארכיון שהועלה.';
$_Lang['install_file_artifact_no_version'] = 'הארכיון מכיל את חבילת Composer %1$s, אך ללא גרסה. הוסיפו "version" לקובץ composer.json שלה או ציינו את הגרסה בשם הקובץ, לדוגמה %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'לא ניתן היה להוסיף את חבילת Composer %1$s לתור: %2$s';
$_Lang['install_file_artifact_invalid'] = 'הארכיון נראה כמו חבילת Composer, אך %1$s אינו JSON תקין עם שם חבילה "name". דבר לא הותקן.';

$_Lang['more'] = 'עוד';
$_Lang['check_updates'] = 'בדיקת עדכונים';
$_Lang['check_updates_title'] = 'חיפוש גרסאות חדשות של Evolution CMS ושל התוספים עכשיו, בלי לחכות לבדיקה היומית';
$_Lang['check_updates_done'] = 'מידע העדכונים רוענן: רשימת החבילות מציגה את הגרסאות החדשות ביותר. פתחו את הדף הראשי כדי לראות את גרסת המערכת ואת התוספים המיושנים:';
$_Lang['check_updates_dashboard'] = 'ראשי';
$_Lang['check_updates_partial'] = 'מידע העדכונים רוענן, אך לא ניתן היה להוריד או לשמור את קטלוג החבילות: ייתכן שהרשימה שלהלן אינה עדכנית. פתחו את הדף הראשי כדי לראות את גרסת המערכת ואת התוספים המיושנים:';
$_Lang['check_updates_failed'] = 'לא ניתן היה לבדוק עדכונים. נסו שוב מאוחר יותר.';
$_Lang['system_task_remedy_title'] = 'החבילה לא הותקנה. אפשר לאשר את מה שהיא צריכה:';
$_Lang['system_task_remedy_replace'] = 'הסרת {package}: לא ניתן להתקין אותה יחד עם החבילה החדשה. ההגדרות והנתונים שלה יישמרו.';
$_Lang['system_task_remedy_all_dependencies'] = 'שינוי חבילות מותקנות שהגרסאות שלהן נעולות (--with-all-dependencies). ייתכן שייכללו גם חבילות של Evolution CMS עצמה.';
$_Lang['system_task_remedy_changes'] = 'מלבד החבילה עצמה, Composer ישנה את:';
$_Lang['system_task_remedy_allow'] = 'אישור והתקנה';

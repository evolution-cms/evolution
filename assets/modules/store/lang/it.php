<?php
/*List pack */
$_Lang['version'] = "Versione";
$_Lang['suthor'] = "autore";
$_Lang['date'] = "Rilasciato";
$_Lang['downloads'] = "Caricato";
$_Lang['install'] = "Installa";
$_Lang['reinstall'] = "Resetta";
$_Lang['update'] = "Aggiorna";
$_Lang['installed'] = "stabilito";
$_Lang['installed2'] = "Installato";
$_Lang['exit'] = "Uscire";
$_Lang['alert_overwrite'] = "L'installazione di questo add-on sovrascrive quelli esistenti. Continuare?";

/*Main*/
$_Lang['store_name'] = "Gestione Pacchetti";
$_Lang['category'] = "Categorie";

/*Login form*/
$_Lang['enter_in_own_repository'] = "Accedi alla repository";
$_Lang['password'] = "Password";
$_Lang['enter'] = "Login";
$_Lang['email'] = "E-mail";
$_Lang['register'] = "Registrati";
$_Lang['own_repository'] = "La mia Repository";
$_Lang['login_errors'] = "E-mail o Password errata";

/* & Tpl filters */
$_Lang['s1_1_reated_on'] = "Creato";
$_Lang['s1_2_name'] = "Titolo";
$_Lang['s1_3_position'] = "Posizione";
$_Lang['s1_4_published'] = "Aggiornamento";
$_Lang['s2_1_up'] = "Discendente";
$_Lang['s2_2_down'] = "Ascendente";
$_Lang['search'] = "Cerca nella Categoria: ";
$_Lang['check_updates'] = "Controlla aggiornamenti";
$_Lang['check_updates_title'] = "Cerca ora nuove versioni di Evolution CMS e degli add-on, senza attendere il controllo giornaliero";
$_Lang['check_updates_done'] = "Informazioni sugli aggiornamenti rinnovate: l'elenco dei pacchetti mostra le versioni più recenti. Apri la Dashboard per vedere la versione del sistema e gli add-on non aggiornati:";
$_Lang['check_updates_dashboard'] = "Dashboard";
$_Lang['check_updates_partial'] = "Informazioni sugli aggiornamenti rinnovate, ma non è stato possibile scaricare o salvare il catalogo dei pacchetti: l'elenco qui sotto potrebbe non essere aggiornato. Apri la Dashboard per vedere la versione del sistema e gli add-on non aggiornati:";
$_Lang['check_updates_failed'] = "Impossibile controllare gli aggiornamenti. Riprova più tardi.";
$_Lang['more'] = "Dettagli";
$_Lang['sort_by'] = "Ordina per:";
$_Lang['sort_default'] = "Predefinito";
$_Lang['sort_title_asc'] = "Nome ↑";
$_Lang['sort_title_desc'] = "Nome ↓";
$_Lang['sort_downloads_asc'] = "Installazioni ↑";
$_Lang['sort_downloads_desc'] = "Installazioni ↓";
$_Lang['console_category'] = "Packages";
$_Lang['console_install_title'] = "Installa via console";
$_Lang['console_install_intro'] = "Questo pacchetto usa il nuovo flusso extras Laravel/composer.";
$_Lang['console_install_step_open_core'] = "1. Vai nella cartella core di questo progetto:";
$_Lang['console_install_step_run_artisan'] = "2. Esegui il comando artisan:";
$_Lang['console_install_command_label'] = "Comando";
$_Lang['console_install_note'] = "Per ora Store mostra solo il comando. L'installazione resta nel flusso console così il modulo non cambia nulla in silenzio.";
$_Lang['console_install_source_label'] = "Sorgente";
$_Lang['system_task_remedy_title'] = "Il pacchetto non è stato installato. Puoi consentire ciò di cui ha bisogno:";
$_Lang['system_task_remedy_replace'] = "Rimuovi {package}: non può essere installato insieme al nuovo pacchetto. Le sue impostazioni e i suoi dati restano.";
$_Lang['system_task_remedy_all_dependencies'] = "Modifica i pacchetti installati le cui versioni sono bloccate (--with-all-dependencies). Possono essere inclusi anche pacchetti dello stesso Evolution CMS.";
$_Lang['system_task_remedy_changes'] = "Oltre al pacchetto stesso, Composer modificherebbe:";
$_Lang['system_task_remedy_allow'] = "Consenti e installa";
$_Lang['source_label_legacy'] = "Legacy";
$_Lang['source_label_console'] = "Console";
$_Lang['popup_version'] = "Versione";
$_Lang['popup_updated'] = "Aggiornato";
$_Lang['popup_author'] = "Autore";
$_Lang['popup_downloads'] = "Download";
$_Lang['popup_source'] = "Sorgente";
$_Lang['popup_readme'] = "README";
$_Lang['popup_open_repo'] = "Apri repository";
$_Lang['popup_loading'] = "Caricamento...";
$_Lang['popup_readme_missing'] = "README.md non trovato ancora per questo pacchetto.";
$_Lang['popup_copy_command'] = "Copia comando";
$_Lang['popup_copied'] = "Copiato";
$_Lang['dev_badge'] = "DEV";
$_Lang['dev_package_warning'] = "Pacchetto dev: nessuna release ancora, sconsigliato in produzione.";

/* Installazione tramite caricamento file */
$_Lang ['install_file'] = "Installa per file";
$_Lang ['choose_file_msg'] = "Scegli un file da caricare e installare";
$_Lang ['install_file_btn'] = "Installa";
$_Lang ['install_file_success'] = "Installazione riuscita";
$_Lang ['install_file_artifact_queued'] = 'Il pacchetto Composer %1$s %2$s è in coda per l\'installazione come attività di sistema #%3$s. Lo scheduler lo installa dall\'archivio caricato.';
$_Lang ['install_file_artifact_no_version'] = 'L\'archivio contiene il pacchetto Composer %1$s ma senza versione. Aggiungi "version" al suo composer.json o indica la versione nel nome del file, ad es. %2$s-1.0.0.zip.';
$_Lang ['install_file_artifact_failed'] = 'Impossibile mettere in coda il pacchetto Composer %1$s: %2$s';
$_Lang ['install_file_artifact_invalid'] = 'L\'archivio sembra un pacchetto Composer, ma %1$s non è un JSON valido con il nome del pacchetto "name". Non è stato installato nulla.';

/* faq */
$_Lang['faq'] = '
<li><a href="https://extras.evo.im/faq/whatfor.html" target="_blank">A cosa serve la repository</a></li>⏎
<li><a href="https://extras.evo.im/faq/howtoadd.html" target="_blank">Come aggiungere un pacchetto alla repository</a></li>⏎
<li><a href="https://extras.evo.im/faq/howtocollect.html" target="_blank">Come creare un pacchetto per la installazione</a></li>';

?>

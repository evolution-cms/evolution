<?php
/*
 * Keys missing here are shown in English: StoreContextService::loadLanguage()
 * loads en.php first and this file on top of it.
 */

/* Installation by file-upload */
$_Lang['install_file_artifact_queued'] = 'O pacote Composer %1$s %2$s está na fila para instalação como tarefa do sistema #%3$s. O agendador vai instalá-lo a partir do arquivo enviado.';
$_Lang['install_file_artifact_no_version'] = 'O arquivo contém o pacote Composer %1$s, mas sem versão. Adicione "version" ao composer.json dele ou indique a versão no nome do arquivo, por exemplo %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'Não foi possível colocar o pacote Composer %1$s na fila: %2$s';
$_Lang['install_file_artifact_invalid'] = 'O arquivo parece um pacote Composer, mas %1$s não é um JSON válido com o nome do pacote "name". Nada foi instalado.';

$_Lang['more'] = 'Mais';
$_Lang['check_updates'] = 'Verificar atualizações';
$_Lang['check_updates_title'] = 'Procurar agora novas versões do Evolution CMS e dos complementos, sem esperar pela verificação diária';
$_Lang['check_updates_done'] = 'Informações de atualização renovadas: a lista de pacotes mostra as versões mais recentes. Abra o Início para ver a versão do sistema e os complementos desatualizados:';
$_Lang['check_updates_dashboard'] = 'Início';
$_Lang['check_updates_partial'] = 'Informações de atualização renovadas, mas não foi possível obter ou salvar o catálogo de pacotes: a lista abaixo pode estar desatualizada. Abra o Início para ver a versão do sistema e os complementos desatualizados:';
$_Lang['check_updates_failed'] = 'Não foi possível verificar atualizações. Tente novamente mais tarde.';
$_Lang['system_task_remedy_title'] = 'O pacote não foi instalado. Você pode permitir o que ele precisa:';
$_Lang['system_task_remedy_replace'] = 'Remover {package}: não pode ser instalado junto com o novo pacote. Suas configurações e seus dados são mantidos.';
$_Lang['system_task_remedy_all_dependencies'] = 'Alterar pacotes instalados cujas versões estão bloqueadas (--with-all-dependencies). Isso pode incluir pacotes do próprio Evolution CMS.';
$_Lang['system_task_remedy_changes'] = 'Além do próprio pacote, o Composer alteraria:';
$_Lang['system_task_remedy_allow'] = 'Permitir e instalar';

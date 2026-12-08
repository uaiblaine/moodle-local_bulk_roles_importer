<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Plugin strings are defined here.
 *
 * @package     local_bulk_roles_importer
 * @category    string
 * @copyright   2026 Anderson Blaine
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['error:allows_not_linked'] = 'o papel foi criado, mas suas listas de permissão não foram vinculadas: {$a}';
$string['error:archive_too_large'] = 'O arquivo ZIP é grande demais para ser importado: ele pode ter no máximo {$a->files} arquivos e {$a->size} de predefinições de papel.';
$string['error:cannot_obtain_roles'] = 'ERRO - não foi possível obter os papéis';
$string['error:cannot_read_file'] = 'não foi possível ler o arquivo';
$string['error:cannot_read_upload'] = 'Não foi possível ler o arquivo enviado.';
$string['error:duplicate_role_name'] = 'O nome de papel "{$a->name}" já é usado pelo papel {$a->other}. Altere o nome na predefinição, por exemplo para "{$a->suggestion}", e importe de novo; até lá este papel não é importado.';
$string['error:duplicate_shortname'] = 'outro arquivo desta importação define o mesmo papel; cada papel deve vir de um único arquivo';
$string['error:extract_failed'] = 'Não foi possível extrair o arquivo ZIP.';
$string['error:file_failed'] = 'FALHOU - {$a->file}: {$a->reason}';
$string['error:git_file_too_large'] = '{$a->path} tem mais de {$a->size}, o máximo de um arquivo de papel';
$string['error:git_too_large'] = 'A importação pelo Git parou antes de gravar qualquer papel: os arquivos de papel lidos somam mais de {$a}, o máximo que uma importação lê.';
$string['error:git_too_many_failures'] = 'A importação pelo Git parou antes de gravar qualquer papel: mais de {$a} arquivos de papel não puderam ser baixados.';
$string['error:git_too_many_files'] = 'A importação pelo Git parou antes de gravar qualquer papel: {$a->count} arquivos de papel correspondem, e uma importação lê no máximo {$a->max}. Restrinja a configuração "Caminhos das predefinições de papel".';
$string['error:import_incomplete'] = 'Importação de papéis do Git incompleta: {$a} arquivo(s) de papel não puderam ser obtidos ou aplicados.';
$string['error:import_running'] = 'Outra importação de papéis está em andamento. Tente novamente quando ela terminar.';
$string['error:incorrect_format_file'] = 'Formato incorreto no arquivo: {$a}';
$string['error:invalid_file_format'] = 'Formato de arquivo inválido. Deve ser um XML ou um ZIP contendo arquivos XML.';
$string['error:invalid_shortname'] = 'nome breve de papel inválido "{$a}"';
$string['error:invalid_xml'] = 'XML inválido';
$string['error:main_branch_time'] = 'ERRO - não foi possível obter a data da última atualização do branch principal';
$string['error:missing_allow_target'] = 'o papel "{$a->shortname}" referenciado em {$a->section} não existe';
$string['error:not_role_xml'] = 'não é um arquivo XML de definição de papel';
$string['error:preset_path_invalid'] = 'Caminho de predefinição de papel inválido "{$a}". Informe um caminho relativo à raiz do repositório.';
$string['error:preset_paths_unmatched'] = 'Nenhuma predefinição de papel em XML correspondeu a estes caminhos no branch "{$a->branch}": {$a->paths}';
$string['error:provider_config'] = 'A configuração do provedor Git é inválida: {$a}';
$string['error:provider_redirect'] = 'A requisição ao provedor Git {$a->endpoint} foi redirecionada (status HTTP {$a->status}) para fora da URL configurada. O redirecionamento não foi seguido, para que o token de acesso permaneça no servidor configurado.';
$string['error:provider_request'] = 'A requisição ao provedor Git {$a->endpoint} falhou com o status HTTP {$a->status}: {$a->message}';
$string['error:provider_response'] = 'O provedor Git retornou uma resposta inesperada para {$a->endpoint}: {$a->message}';
$string['error:role_failed'] = 'FALHOU - {$a->file} ({$a->shortname}): {$a->reason}';
$string['error:role_missing'] = 'papel não encontrado';
$string['error:shortname_exists'] = 'Já existe um papel com o nome breve "{$a}"';
$string['error:shortname_mismatch'] = 'O papel de destino não tem o nome breve "{$a}"';
$string['error:strategy_does_not_exist'] = 'ERRO - fonte: {$a} não existe';
$string['error:strategy_not_automatic'] = 'ERRO - fonte: {$a} não é automática';
$string['error:unknown'] = 'Erro desconhecido';
$string['error:unknown_file'] = 'arquivo desconhecido';
$string['error:upload_failed'] = 'Não foi possível salvar o arquivo enviado. Tente novamente.';
$string['error:upload_file_too_large'] = 'O arquivo de papel {$a->file} tem mais de {$a->size}, o máximo de um arquivo de papel. Nada foi importado.';
$string['error:upload_too_large'] = 'O arquivo enviado tem mais de {$a}, o máximo de um arquivo de papel. Nada foi importado.';
$string['form:description'] = 'Descrição';
$string['form:descriptiontext'] = 'Você pode enviar um único arquivo XML ou um arquivo ZIP contendo arquivos XML.';
$string['form:import'] = 'Importar';
$string['header:file'] = 'Arquivo';
$string['header:fileinfo'] = 'Selecione o arquivo do qual importar os papéis.';
$string['header:github'] = 'GitHub';
$string['header:githubinfo'] = 'Informe os dados do GitHub para importar papéis de um repositório.';
$string['header:gitlab'] = 'GitLab';
$string['header:gitlabinfo'] = 'Informe os dados do GitLab para importar papéis de um repositório.';
$string['import:runsuccesslogheader'] = 'Log da importação';
$string['label:allowedroles'] = 'Papéis permitidos';
$string['label:allowedrolesdescription'] = 'Nomes breves dos papéis que uma importação pode criar ou atualizar, um por linha ou separados por vírgulas, por exemplo editingteacher ou customreviewer. A predefinição de qualquer outro papel é ignorada e o registro informa isso. Vale para o envio de arquivos e para a importação pelo Git. Deixe vazio para permitir todos os papéis, inclusive os do core.';
$string['label:filesource'] = 'Selecionar arquivo';
$string['label:filesource_help'] = 'Selecione o arquivo com os arquivos de papel a importar.';
$string['label:githubmain'] = 'Branch principal';
$string['label:githubmain_help'] = 'Informe o nome do branch principal do GitHub.';
$string['label:githubproject'] = 'Projeto';
$string['label:githubproject_help'] = 'Informe o repositório do GitHub como owner/repository, por exemplo agiledrop/moodle-roles. Deixe vazio para manter a importação pelo Git desligada.';
$string['label:githubtoken'] = 'Token de autenticação';
$string['label:githubtoken_help'] = 'Informe seu token de acesso pessoal do GitHub. Esse token é necessário para acessar repositórios privados pela API do GitHub.
Você pode criar um seguindo as instruções em https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/managing-your-personal-access-tokens';
$string['label:githuburl'] = 'URL do GitHub';
$string['label:githuburl_help'] = 'A URL da API do GitHub: https://api.github.com, ou a URL da API de um servidor GitHub Enterprise. O token de acesso só é enviado por https e nunca segue um redirecionamento para outro servidor.';
$string['label:gitlabmain'] = 'Branch principal';
$string['label:gitlabmain_help'] = 'Informe o nome do branch principal do GitLab.';
$string['label:gitlabproject'] = 'Projeto';
$string['label:gitlabproject_help'] = 'Informe o caminho completo do projeto no GitLab, por exemplo group/subgroup/project, ou o ID numérico do projeto. Deixe vazio para manter a importação pelo Git desligada.';
$string['label:gitlabtoken'] = 'Token de autenticação';
$string['label:gitlabtoken_help'] = 'Informe seu token de acesso pessoal ou de projeto do GitLab. Esse token é necessário para acessar repositórios privados pela API do GitLab.
Você pode criar um token de acesso pessoal em https://docs.gitlab.com/user/profile/personal_access_tokens/#create-a-personal-access-token
ou um token de acesso de projeto em https://docs.gitlab.com/user/project/settings/project_access_tokens/#create-a-project-access-token';
$string['label:gitlaburl'] = 'URL do GitLab';
$string['label:gitlaburl_help'] = 'A URL base da instância do GitLab, por exemplo https://gitlab.com. O token de acesso só é enviado por https e nunca segue um redirecionamento para outro servidor.';
$string['label:omittedcapabilities'] = 'Capacidades que a predefinição omite';
$string['label:omittedcapabilities_inherit'] = 'Voltar para herdar';
$string['label:omittedcapabilities_keep'] = 'Manter o valor do papel';
$string['label:omittedcapabilitiesdescription'] = 'O que uma importação faz, ao atualizar um papel, com uma capacidade que o papel sobrescreve mas que a seção de permissões da predefinição não cita.

* **Manter o valor do papel**: a sobrescrita fica. Para removê-la, liste a capacidade como inherit na seção de permissões da predefinição.
* **Voltar para herdar**: a sobrescrita é removida, e o papel fica exatamente com as capacidades que a predefinição cita, como faz o editor de papéis do Moodle ao aplicar uma predefinição.

Quando usar cada uma:

* As predefinições citam só as capacidades que mudam, e outras sobrescritas são feitas à mão no site: **Manter o valor do papel**.
* As predefinições são exportadas de um site de referência e são a definição completa de cada papel: **Voltar para herdar**.

**Exemplo**: um papel permite moodle/site:viewreports e a nova predefinição não a cita mais. Com **Voltar para herdar** a importação remove essa sobrescrita; com **Manter o valor do papel** o papel continua a permiti-la.

Uma predefinição sem seção de permissões não muda nenhuma capacidade com qualquer das opções; com **Voltar para herdar**, uma seção de permissões vazia remove todas as sobrescritas. Vale para o envio de arquivos e para a importação pelo Git, e só para sobrescritas no contexto do sistema.';
$string['label:preset_paths'] = 'Caminhos das predefinições de papel';
$string['label:preset_paths_help'] = 'Informe uma pasta ou um caminho de arquivo XML relativo ao repositório por linha, por exemplo roles/moodle-5 ou roles/teacher.xml. Os caminhos de pastas incluem as subpastas. Deixe vazio para importar todos os arquivos XML do branch.';
$string['label:rolesretrievalsource'] = 'Fonte da importação de papéis';
$string['label:rolesretrievalsourcedescription'] = 'De qual fonte você deseja importar os papéis.';
$string['label:scheduledtasksettings'] = 'Editar agendamento';
$string['label:scheduledtasksettingsdescription'] = 'Ir para as configurações da tarefa agendada.';
$string['label:taskgitlabroles'] = 'Importador de papéis em lote - Importar papéis do GitLab.';
$string['label:taskimportroles'] = 'Importador de papéis em lote - Importar papéis da fonte selecionada.';
$string['log:allows_linked'] = '[criado, listas de permissão vinculadas]';
$string['log:import_roles'] = 'IMPORTAR PAPÉIS DA FONTE: {$a}';
$string['log:lastimport_kept'] = 'Alguns papéis falharam, então a data da última importação não foi atualizada. Os papéis alterados serão processados novamente na próxima execução.';
$string['log:no_repository'] = 'Nenhum repositório Git está configurado, então nada foi importado. Defina o projeto nas configurações do plugin para importar do Git.';
$string['log:role_created'] = '- {$a} [criado]';
$string['log:role_not_allowed'] = '- {$a} [ignorado: fora dos papéis permitidos]';
$string['log:rolled_back'] = '[alterações revertidas]';
$string['log:summary'] = 'Criados: {$a->created}, atualizados: {$a->updated}, sem alteração: {$a->unchanged}, com falha: {$a->failed}';
$string['log:updated'] = '[atualizado]';
$string['pluginname'] = 'Importador de papéis em lote';
$string['privacy:metadata'] = 'O plugin Importador de papéis em lote não armazena nenhum dado pessoal.';
$string['provider:file'] = 'Arquivo';
$string['provider:github'] = 'GitHub';
$string['provider:gitlab'] = 'GitLab';
$string['settings:pagetitlefile'] = 'Importar papéis de um arquivo';
$string['settings:pagetitlemain'] = 'Configurações do importador de papéis em lote';

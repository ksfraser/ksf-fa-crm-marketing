<?php
declare(strict_types=1);
require_once __DIR__ . '/ComposerDependencies.php';
\ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
$autoload_path = dirname(__FILE__) . '/vendor/autoload.php';
if (file_exists($autoload_path)) { require_once $autoload_path; }
require_once __DIR__ . '/includes/common.inc';
require_once __DIR__ . '/includes/events.inc';
use ksfraser\RelatedTo\DTO\RelatedRecordDto;
use ksfraser\FrontAccounting\Common\Traits\WorkflowHooksTrait;
if (!defined('SS_KSF_CRM')) {
    define('SS_KSF_CRM', 114 << 8);
}
if (!defined('SA_KSF_CRM_MARKETING_VIEW')) {
    define('SA_KSF_CRM_MARKETING_VIEW', SS_KSF_CRM | 37);
    define('SA_KSF_CRM_MARKETING_MANAGE', SS_KSF_CRM | 38);
    define('SA_KSF_CRM_MARKETING_ADMIN', SS_KSF_CRM | 39);
}
class hooks_ksf_FA_CRM_Marketing extends hooks {
    use WorkflowHooksTrait;
    const RESPONDERS = array('RELATED_TO_FIELDS', 'MARKETING_RESOLVE', 'MARKETING_FIELDS', 'MARKETING_LIST', 'authorize', 'marketing_before_save', 'marketing_after_save', 'marketing_before_delete', 'marketing_after_delete');
    var $module_name = 'ksf_FA_CRM_Marketing';
    var $version = '1.0.0';
    function __construct() {
        parent::__construct();
        $this->registerWorkflowType('marketing', 'ksf_fa_crm_marketing');
    }
    function install_tabs($app) { }
    function install_options($app) { }
    function install_access() {
        $security_sections[SS_KSF_CRM] = _("CRM Management");
        $security_areas['SA_KSF_CRM_MARKETING_VIEW'] = array(SA_KSF_CRM_MARKETING_VIEW, _("View marketing campaigns"));
        $security_areas['SA_KSF_CRM_MARKETING_MANAGE'] = array(SA_KSF_CRM_MARKETING_MANAGE, _("Manage marketing campaigns"));
        $security_areas['SA_KSF_CRM_MARKETING_ADMIN'] = array(SA_KSF_CRM_MARKETING_ADMIN, _("Administer marketing"));
        return array($security_areas, $security_sections);
    }
    function activate_extension($company, $check_only = true) {
        if ($check_only) { return true; }
        \ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
        $this->update_databases($company, array(
            '0_ksf_crm_marketing_campaigns.sql' => array('ksf_crm_marketing_campaigns'),
        ), false);
        return true;
    }
    private function ensure_composer_dependencies() {
        \ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);
    }
    public function getModuleConstants(&$data, $opts = null) {
        $data['constants'] = array(
            'SS_KSF_CRM' => SS_KSF_CRM,
            'SA_KSF_CRM_MARKETING_VIEW' => SA_KSF_CRM_MARKETING_VIEW,
            'SA_KSF_CRM_MARKETING_MANAGE' => SA_KSF_CRM_MARKETING_MANAGE,
            'SA_KSF_CRM_MARKETING_ADMIN' => SA_KSF_CRM_MARKETING_ADMIN,
        );
        return true;
    }
    public function getModuleCapabilities(&$data, $opts = null) {
        $data['capabilities'] = self::RESPONDERS;
        return true;
    }
    public function hasCapability(&$data, $opts) {
        $capability = is_array($opts) && isset($opts['capability']) ? $opts['capability'] : null;
        if ($capability === null && isset($data['capability'])) { $capability = $data['capability']; }
        $data['has_capability'] = in_array($capability, self::RESPONDERS, true);
        return $data['has_capability'];
    }
    public function respondToCapabilityRequest(&$data, $opts = null) {
        $request = is_array($opts) && isset($opts['request']) ? $opts['request'] : (isset($data['request']) ? $data['request'] : 'capabilities');
        $data['request'] = $request;
        $data['module'] = $this->module_name;
        if (strpos($request, 'has:') === 0) { return $this->hasCapability($data, array('capability' => substr($request, 4))); }
        switch ($request) {
            case 'capabilities': return $this->getModuleCapabilities($data, $opts);
            case 'constants': return $this->getModuleConstants($data, $opts);
            default: $data['error'] = 'Unknown request type: ' . $request; return null;
        }
    }
    public function RELATED_TO_FIELDS(&$data, $opts = null) {
        if (!isset($data['module']) || !is_string($data['module'])) { $data['error'] = 'RELATED_TO_FIELDS requires data[module]'; return null; }
        if (!isset($data['type']) || !is_string($data['type'])) { $data['error'] = 'RELATED_TO_FIELDS requires data[type]'; return null; }
        if ($data['type'] !== 'ksf_crm_marketing_campaign') { return null; }
        if (!isset($data['fields']) || !is_array($data['fields'])) { $data['fields'] = array(); }
        $data['fields'] = array_merge($data['fields'], array(
            'campaign_id' => _('Campaign ID'),
            'name' => _('Campaign Name'),
            'channel' => _('Channel'),
            'start_date' => _('Start Date'),
            'end_date' => _('End Date'),
            'budget' => _('Budget'),
            'target' => _('Target'),
            'status' => _('Status'),
        ));
        return null;
    }
    public function MARKETING_RESOLVE(&$data, $opts = null) {
        if (!isset($data['campaign_id']) || !is_numeric($data['campaign_id'])) { $data['error'] = 'MARKETING_RESOLVE requires data[campaign_id]'; return null; }
        if (!isset($data['dto']) || !$data['dto'] instanceof RelatedRecordDto) { $data['error'] = 'MARKETING_RESOLVE requires data[dto] as RelatedRecordDto'; return null; }
        $service = new \Ksfraser\FrontAccounting\CRM\Marketing\Service\MarketingService();
        $data['result'] = $service->resolveById((int) $data['campaign_id'], $data['dto']);
        return null;
    }
    public function MARKETING_FIELDS(&$data, $opts = null) {
        $data['fields'] = array(
            'campaign_id' => _('Campaign ID'),
            'name' => _('Campaign Name'),
            'channel' => _('Channel'),
            'start_date' => _('Start Date'),
            'end_date' => _('End Date'),
            'budget' => _('Budget'),
            'target' => _('Target'),
            'status' => _('Status'),
        );
        return null;
    }
    public function MARKETING_LIST(&$data, $opts = null) {
        $service = new \Ksfraser\FrontAccounting\CRM\Marketing\Service\MarketingService();
        $data['result'] = $service->listAll();
        return null;
    }
    public function authorize(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'marketing') {
            return null;
        }
        if (!isset($data['action'])) {
            return null;
        }
        $userId = isset($data['user_id']) ? (int) $data['user_id'] : 0;
        $action = (string) $data['action'];
        $resId  = isset($data['resource_id']) ? (int) $data['resource_id'] : null;
        if ($userId <= 0) {
            return null;
        }
        $this->logRbacCheck($userId, $action, 'marketing', $resId);
        if ($action === 'create') {
            return $this->userHasArea('SA_KSF_CRM_MARKETING_MANAGE');
        }
        if ($resId !== null) {
            return $this->checkRecordAccess($userId, $action, $resId);
        }
        if ($action === 'view' || $action === 'list') {
            return $this->userHasArea('SA_KSF_CRM_MARKETING_VIEW');
        }
        if ($action === 'edit') {
            return $this->userHasArea('SA_KSF_CRM_MARKETING_MANAGE');
        }
        if ($action === 'delete') {
            return $this->userHasArea('SA_KSF_CRM_MARKETING_ADMIN');
        }
        return null;
    }
    private function checkRecordAccess(int $userId, string $action, int $recordId) {
        global $db;
        if (!$db) {
            return null;
        }
        if ($action === 'delete') {
            return $this->userHasArea('SA_KSF_CRM_MARKETING_ADMIN');
        }
        $row = db_fetch_assoc(db_query(
            "SELECT owned_by_person_id FROM " . TB_PREF . "ksf_crm_marketing_campaigns
             WHERE id = " . (int)$recordId,
            'Cannot read marketing campaign'
        ));
        if (!$row) {
            if ($action === 'delete') {
                return $this->userHasArea('SA_KSF_CRM_MARKETING_ADMIN');
            }
            return $this->userHasArea('SA_KSF_CRM_MARKETING_VIEW');
        }
        $ownerPersonId = $row['owned_by_person_id'] ?? null;
        if ($ownerPersonId && $ownerPersonId === $userId) {
            if ($action === 'view' || $action === 'edit') {
                return $this->userHasArea('SA_KSF_CRM_MARKETING_VIEW') ||
                       $this->userHasArea('SA_KSF_CRM_MARKETING_MANAGE');
            }
        }
        if ($action === 'view') {
            return $this->userHasArea('SA_KSF_CRM_MARKETING_VIEW');
        }
        if ($action === 'edit') {
            return $this->userHasArea('SA_KSF_CRM_MARKETING_MANAGE');
        }
        return null;
    }
    private function userHasArea(string $area): bool {
        return function_exists('can_access') && can_access($area);
    }
    private function logRbacCheck(int $userId, string $action, string $module, ?int $recordId) {
        $payload = array(
            'module'   => $this->module_name,
            'level'    => 'info',
            'message'  => 'RBAC check: ' . $action . ' on ' . $module . ' for user ' . $userId,
            'context'  => array(
                'action'      => $action,
                'module'      => $module,
                'record_id'   => $recordId,
                'user_id'     => $userId,
            ),
            'user_id'  => $userId,
        );
        if (function_exists('hook_invoke_all')) {
            hook_invoke_all('ksf_log', $payload);
        }
    }
    public function marketing_before_save(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'marketing') {
            return null;
        }
        $payload = $data;
        $this->fireWorkflowHook('marketing', 'before_save', $payload);
        $this->logMarketingAction('marketing_before_save', $data);
        return null;
    }
    public function marketing_after_save(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'marketing') {
            return null;
        }
        $payload = $data;
        $this->fireWorkflowHook('marketing', 'after_save', $payload);
        $this->logMarketingAction('marketing_after_save', $data);
        return null;
    }
    public function marketing_before_delete(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'marketing') {
            return null;
        }
        $this->fireWorkflowHook('marketing', 'before_delete', $data);
        $this->logMarketingAction('marketing_before_delete', $data);
        return null;
    }
    public function marketing_after_delete(&$data, $opts = null) {
        if (!isset($data['module']) || $data['module'] !== 'marketing') {
            return null;
        }
        $this->fireWorkflowHook('marketing', 'after_delete', $data);
        $this->logMarketingAction('marketing_after_delete', $data);
        return null;
    }
    private function logMarketingAction(string $action, array $data) {
        $payload = array(
            'module'   => $this->module_name,
            'level'    => 'info',
            'message'  => 'Marketing action: ' . $action,
            'context'  => $data,
            'user_id'  => isset($data['user_id']) ? (int) $data['user_id'] : 0,
        );
        if (function_exists('hook_invoke_all')) {
            hook_invoke_all('ksf_log', $payload);
        }
    }
}

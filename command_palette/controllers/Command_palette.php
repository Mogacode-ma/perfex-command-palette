<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Command_palette extends AdminController
{
    public function settings()
    {
        if (!is_admin()) access_denied('command_palette');
        if ($this->input->post('shortcut')) {
            $valid = ['cmd_k', 'cmd_p', 'alt_k', 'alt_space', 'ctrl_space'];
            $val = $this->input->post('shortcut');
            if (in_array($val, $valid, true)) {
                update_option('cmdpal_shortcut', $val);
                set_alert('success', _l('cmdpal_settings_saved'));
            }
            redirect(admin_url('command_palette/settings'));
        }
        $this->load->view('command_palette/settings', [
            'shortcut' => get_option('cmdpal_shortcut') ?: 'cmd_k',
            'title'    => _l('cmdpal_settings_menu'),
        ]);
    }

    public function search()
    {
        if (!is_staff_logged_in()) {
            return $this->output->set_status_header(403)->set_output(json_encode([]));
        }
        $q = trim((string) $this->input->get('q'));
        if ($q === '' || strlen($q) < 2) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode($this->_quick_actions()));
        }

        $like    = '%' . $q . '%';
        $results = [];

        // 1) Clients
        $rows = $this->db->select('userid id, company, vat')->from(db_prefix() . 'clients')
            ->like('company', $q)->or_like('vat', $q)
            ->limit(8)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = ['type'=>'client','icon'=>'fa-solid fa-user','label'=>$r['company'],
                          'sub'=>$r['vat']?'VAT '.$r['vat']:'','url'=>admin_url('clients/client/'.(int)$r['id'])];
        }

        // 2) Invoices (number or client)
        $rows = $this->db->select('i.id, i.number, i.prefix, i.total, c.company')
            ->from(db_prefix().'invoices i')
            ->join(db_prefix().'clients c', 'c.userid = i.clientid', 'left')
            ->where("(CONCAT(i.prefix, LPAD(i.number, 6, '0')) LIKE '$like' OR c.company LIKE '$like')", null, false)
            ->limit(8)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = ['type'=>'invoice','icon'=>'fa-solid fa-file-invoice-dollar',
                'label'=>($r['prefix']?:'INV-').str_pad((string)$r['number'],6,'0',STR_PAD_LEFT),
                'sub'=>$r['company'].' · '.app_format_money($r['total'], get_option('default_currency')?:''),
                'url'=>admin_url('invoices/list_invoices/'.(int)$r['id'])];
        }

        // 2b) DEEP: invoices via line item description
        $rows = $this->db->select('i.id, i.number, i.prefix, c.company, it.description')
            ->from(db_prefix().'itemable it')
            ->join(db_prefix().'invoices i', 'i.id = it.rel_id AND it.rel_type = "invoice"', 'inner')
            ->join(db_prefix().'clients c', 'c.userid = i.clientid', 'left')
            ->like('it.description', $q)
            ->group_by('i.id')
            ->limit(4)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = ['type'=>'invoice','icon'=>'fa-solid fa-magnifying-glass-plus',
                'label'=>($r['prefix']?:'INV-').str_pad((string)$r['number'],6,'0',STR_PAD_LEFT),
                'sub'=>'in line item: '.mb_strimwidth(strip_tags((string)$r['description']),0,60,'…'),
                'url'=>admin_url('invoices/list_invoices/'.(int)$r['id'])];
        }

        // 3) Estimates
        $rows = $this->db->select('e.id, e.number, e.prefix, e.total, c.company')
            ->from(db_prefix().'estimates e')
            ->join(db_prefix().'clients c', 'c.userid = e.clientid', 'left')
            ->where("(CONCAT(e.prefix, LPAD(e.number, 6, '0')) LIKE '$like' OR c.company LIKE '$like')", null, false)
            ->limit(6)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = ['type'=>'estimate','icon'=>'fa-solid fa-file-lines',
                'label'=>($r['prefix']?:'EST-').str_pad((string)$r['number'],6,'0',STR_PAD_LEFT),
                'sub'=>$r['company'],'url'=>admin_url('estimates/list_estimates/'.(int)$r['id'])];
        }

        // 4) Projects
        $rows = $this->db->select('p.id, p.name, c.company')->from(db_prefix().'projects p')
            ->join(db_prefix().'clients c', 'c.userid = p.clientid', 'left')
            ->like('p.name', $q)->limit(6)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = ['type'=>'project','icon'=>'fa-solid fa-diagram-project',
                'label'=>$r['name'],'sub'=>$r['company'],'url'=>admin_url('projects/view/'.(int)$r['id'])];
        }

        // 4b) DEEP: projects via project notes content
        if ($this->db->table_exists(db_prefix().'project_notes')) {
            $rows = $this->db->select('p.id, p.name, c.company, pn.content')
                ->from(db_prefix().'project_notes pn')
                ->join(db_prefix().'projects p', 'p.id = pn.project_id', 'inner')
                ->join(db_prefix().'clients c', 'c.userid = p.clientid', 'left')
                ->like('pn.content', $q)
                ->group_by('p.id')
                ->limit(3)->get()->result_array();
            foreach ($rows as $r) {
                $results[] = ['type'=>'project','icon'=>'fa-solid fa-magnifying-glass-plus',
                    'label'=>$r['name'],
                    'sub'=>'in note: '.mb_strimwidth(strip_tags((string)$r['content']),0,60,'…'),
                    'url'=>admin_url('projects/view/'.(int)$r['id'])];
            }
        }

        // 5) Tasks
        $rows = $this->db->select('id, name, status')->from(db_prefix().'tasks')
            ->like('name', $q)->limit(6)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = ['type'=>'task','icon'=>'fa-solid fa-check-double',
                'label'=>$r['name'],'sub'=>'Status: '.(int)$r['status'],
                'url'=>admin_url('tasks/view/'.(int)$r['id'])];
        }

        // 6) Tickets
        $rows = $this->db->select('ticketid id, subject, ticketkey')->from(db_prefix().'tickets')
            ->like('subject', $q)->or_like('ticketkey', $q)
            ->limit(5)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = ['type'=>'ticket','icon'=>'fa-solid fa-life-ring',
                'label'=>$r['subject'],'sub'=>'#'.$r['ticketkey'],
                'url'=>admin_url('tickets/ticket/'.(int)$r['id'])];
        }

        // 6b) DEEP: tickets via reply message
        if ($this->db->table_exists(db_prefix().'ticket_replies')) {
            $rows = $this->db->select('t.ticketid id, t.subject, t.ticketkey, tr.message')
                ->from(db_prefix().'ticket_replies tr')
                ->join(db_prefix().'tickets t', 't.ticketid = tr.ticketid', 'inner')
                ->like('tr.message', $q)
                ->group_by('t.ticketid')
                ->limit(3)->get()->result_array();
            foreach ($rows as $r) {
                $results[] = ['type'=>'ticket','icon'=>'fa-solid fa-magnifying-glass-plus',
                    'label'=>$r['subject'],
                    'sub'=>'in reply: '.mb_strimwidth(strip_tags((string)$r['message']),0,60,'…'),
                    'url'=>admin_url('tickets/ticket/'.(int)$r['id'])];
            }
        }

        // 7) Leads
        $rows = $this->db->select('id, name, company')->from(db_prefix().'leads')
            ->like('name', $q)->or_like('company', $q)->or_like('email', $q)
            ->limit(5)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = ['type'=>'lead','icon'=>'fa-solid fa-fire',
                'label'=>$r['name'],'sub'=>$r['company'],
                'url'=>admin_url('leads/index/'.(int)$r['id'])];
        }

        // 8) Contracts
        $rows = $this->db->select('c.id, c.subject, cl.company')->from(db_prefix().'contracts c')
            ->join(db_prefix().'clients cl', 'cl.userid = c.client', 'left')
            ->like('c.subject', $q)->limit(4)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = ['type'=>'contract','icon'=>'fa-solid fa-file-signature',
                'label'=>$r['subject'],'sub'=>$r['company'],
                'url'=>admin_url('contracts/contract/'.(int)$r['id'])];
        }

        // 9) Expenses
        $rows = $this->db->select('e.id, e.expense_name, e.amount, c.company')
            ->from(db_prefix().'expenses e')
            ->join(db_prefix().'clients c', 'c.userid = e.clientid', 'left')
            ->like('e.expense_name', $q)->or_like('e.note', $q)->limit(4)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = ['type'=>'expense','icon'=>'fa-solid fa-receipt',
                'label'=>$r['expense_name']?:('Expense #'.$r['id']),
                'sub'=>app_format_money($r['amount'], get_option('default_currency')?:''),
                'url'=>admin_url('expenses/list_expenses/'.(int)$r['id'])];
        }

        // 10) Quick actions matching query
        $actions = $this->_quick_actions();
        foreach ($actions as $a) {
            if (stripos($a['label'], $q) !== false) $results[] = $a;
        }

        // 11) Hook: other modules can append their own results.
        // Filter signature: array $results, string $query
        $results = hooks()->apply_filters('cmdpal_extra_results', $results, $q);

        return $this->output->set_content_type('application/json')->set_output(json_encode(array_values($results)));
    }

    public function recent()
    {
        if (!is_staff_logged_in()) return $this->output->set_status_header(403);
        $sid = (int) get_staff_user_id();
        $rows = $this->db->where('staffid', $sid)
            ->order_by('opened_at', 'desc')->limit(10)
            ->get(db_prefix() . 'cmdpal_recent')->result_array();
        return $this->output->set_content_type('application/json')->set_output(json_encode($rows));
    }

    public function track()
    {
        if (!is_staff_logged_in()) return $this->output->set_status_header(403);
        $payload = json_decode($this->input->raw_input_stream, true);
        if (!is_array($payload) || empty($payload['url'])) {
            return $this->output->set_status_header(422);
        }
        $sid = (int) get_staff_user_id();
        $url = mb_substr((string) $payload['url'], 0, 255);
        $data = [
            'staffid'   => $sid,
            'type'      => mb_substr((string)($payload['type'] ?? ''), 0, 40),
            'url'       => $url,
            'label'     => mb_substr((string)($payload['label'] ?? ''), 0, 255),
            'sub'       => mb_substr((string)($payload['sub'] ?? ''), 0, 255),
            'icon'      => mb_substr((string)($payload['icon'] ?? ''), 0, 80),
            'opened_at' => date('Y-m-d H:i:s'),
        ];
        $exists = $this->db->where(['staffid' => $sid, 'url' => $url])->get(db_prefix() . 'cmdpal_recent')->row();
        if ($exists) {
            $this->db->where('id', $exists->id)->update(db_prefix() . 'cmdpal_recent', ['opened_at' => $data['opened_at']]);
        } else {
            $this->db->insert(db_prefix() . 'cmdpal_recent', $data);
        }
        // Cap to 20 per user; drop oldest beyond that
        $this->db->where('staffid', $sid)->order_by('opened_at','desc')->limit(20, 0);
        $keep = $this->db->select('id')->get(db_prefix() . 'cmdpal_recent')->result_array();
        if (count($keep) === 20) {
            $keep_ids = array_column($keep, 'id');
            $this->db->where('staffid', $sid)->where_not_in('id', $keep_ids)->delete(db_prefix() . 'cmdpal_recent');
        }
        return $this->output->set_content_type('application/json')->set_output(json_encode(['ok' => true]));
    }

    private function _quick_actions()
    {
        $actions = [
            ['type'=>'action','icon'=>'fa-solid fa-plus','label'=>_l('cmdpal_new_invoice'),'sub'=>'','url'=>admin_url('invoices/invoice')],
            ['type'=>'action','icon'=>'fa-solid fa-plus','label'=>_l('cmdpal_new_estimate'),'sub'=>'','url'=>admin_url('estimates/estimate')],
            ['type'=>'action','icon'=>'fa-solid fa-plus','label'=>_l('cmdpal_new_client'),'sub'=>'','url'=>admin_url('clients/client')],
            ['type'=>'action','icon'=>'fa-solid fa-plus','label'=>_l('cmdpal_new_project'),'sub'=>'','url'=>admin_url('projects/project')],
            ['type'=>'action','icon'=>'fa-solid fa-plus','label'=>_l('cmdpal_new_task'),'sub'=>'','url'=>admin_url('tasks')],
            ['type'=>'action','icon'=>'fa-solid fa-plus','label'=>_l('cmdpal_new_lead'),'sub'=>'','url'=>admin_url('leads')],
            ['type'=>'action','icon'=>'fa-solid fa-plus','label'=>_l('cmdpal_new_ticket'),'sub'=>'','url'=>admin_url('tickets/ticket')],
            ['type'=>'action','icon'=>'fa-solid fa-plus','label'=>_l('cmdpal_new_expense'),'sub'=>'','url'=>admin_url('expenses/expense')],
            ['type'=>'nav','icon'=>'fa-solid fa-arrow-right','label'=>_l('cmdpal_go_dashboard'),'sub'=>'','url'=>admin_url()],
            ['type'=>'nav','icon'=>'fa-solid fa-arrow-right','label'=>_l('cmdpal_go_reports'),'sub'=>'','url'=>admin_url('reports/sales')],
            ['type'=>'nav','icon'=>'fa-solid fa-arrow-right','label'=>_l('cmdpal_go_settings'),'sub'=>'','url'=>admin_url('settings')],
        ];
        return hooks()->apply_filters('cmdpal_extra_actions', $actions);
    }
}

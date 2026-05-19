<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Command_palette extends AdminController
{
    public function search()
    {
        if (!is_staff_logged_in()) {
            return $this->output->set_status_header(403)->set_output(json_encode([]));
        }
        $q = trim((string) $this->input->get('q'));
        if ($q === '' || strlen($q) < 2) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode($this->_quick_actions()));
        }

        $results = [];
        $like    = '%' . $q . '%';
        $admin   = is_admin();
        $sid     = (int) get_staff_user_id();

        // 1) Clients
        $rows = $this->db
            ->select('userid id, company, vat')
            ->from(db_prefix() . 'clients')
            ->like('company', $q)->or_like('vat', $q)
            ->limit(8)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = [
                'type'  => 'client',
                'icon'  => 'fa-solid fa-user',
                'label' => $r['company'],
                'sub'   => $r['vat'] ? 'VAT ' . $r['vat'] : '',
                'url'   => admin_url('clients/client/' . (int) $r['id']),
            ];
        }

        // 2) Invoices  (number padding aware — we just match raw number / clientnote / id)
        $rows = $this->db
            ->select('i.id, i.number, i.prefix, i.total, c.company')
            ->from(db_prefix() . 'invoices i')
            ->join(db_prefix() . 'clients c', 'c.userid = i.clientid', 'left')
            ->where("(CONCAT(i.prefix, LPAD(i.number, 6, '0')) LIKE '$like' OR c.company LIKE '$like')", null, false)
            ->limit(8)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = [
                'type'  => 'invoice',
                'icon'  => 'fa-solid fa-file-invoice-dollar',
                'label' => ($r['prefix'] ?: 'INV-') . str_pad((string) $r['number'], 6, '0', STR_PAD_LEFT),
                'sub'   => $r['company'] . ' · ' . app_format_money($r['total'], get_option('default_currency') ?: ''),
                'url'   => admin_url('invoices/list_invoices/' . (int) $r['id']),
            ];
        }

        // 3) Estimates
        $rows = $this->db
            ->select('e.id, e.number, e.prefix, e.total, c.company')
            ->from(db_prefix() . 'estimates e')
            ->join(db_prefix() . 'clients c', 'c.userid = e.clientid', 'left')
            ->where("(CONCAT(e.prefix, LPAD(e.number, 6, '0')) LIKE '$like' OR c.company LIKE '$like')", null, false)
            ->limit(6)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = [
                'type'  => 'estimate',
                'icon'  => 'fa-solid fa-file-lines',
                'label' => ($r['prefix'] ?: 'EST-') . str_pad((string) $r['number'], 6, '0', STR_PAD_LEFT),
                'sub'   => $r['company'],
                'url'   => admin_url('estimates/list_estimates/' . (int) $r['id']),
            ];
        }

        // 4) Projects
        $rows = $this->db
            ->select('p.id, p.name, c.company, p.status')
            ->from(db_prefix() . 'projects p')
            ->join(db_prefix() . 'clients c', 'c.userid = p.clientid', 'left')
            ->like('p.name', $q)
            ->limit(8)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = [
                'type'  => 'project',
                'icon'  => 'fa-solid fa-diagram-project',
                'label' => $r['name'],
                'sub'   => $r['company'],
                'url'   => admin_url('projects/view/' . (int) $r['id']),
            ];
        }

        // 5) Tasks
        $rows = $this->db
            ->select('id, name, status')
            ->from(db_prefix() . 'tasks')
            ->like('name', $q)
            ->limit(8)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = [
                'type'  => 'task',
                'icon'  => 'fa-solid fa-check-double',
                'label' => $r['name'],
                'sub'   => 'Status: ' . (int) $r['status'],
                'url'   => admin_url('tasks/view/' . (int) $r['id']),
            ];
        }

        // 6) Tickets
        $rows = $this->db
            ->select('ticketid id, subject, ticketkey')
            ->from(db_prefix() . 'tickets')
            ->like('subject', $q)->or_like('ticketkey', $q)
            ->limit(6)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = [
                'type'  => 'ticket',
                'icon'  => 'fa-solid fa-life-ring',
                'label' => $r['subject'],
                'sub'   => '#' . $r['ticketkey'],
                'url'   => admin_url('tickets/ticket/' . (int) $r['id']),
            ];
        }

        // 7) Leads
        $rows = $this->db
            ->select('id, name, company')
            ->from(db_prefix() . 'leads')
            ->like('name', $q)->or_like('company', $q)->or_like('email', $q)
            ->limit(6)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = [
                'type'  => 'lead',
                'icon'  => 'fa-solid fa-fire',
                'label' => $r['name'],
                'sub'   => $r['company'],
                'url'   => admin_url('leads/index/' . (int) $r['id']),
            ];
        }

        // 8) Contracts
        $rows = $this->db
            ->select('c.id, c.subject, cl.company')
            ->from(db_prefix() . 'contracts c')
            ->join(db_prefix() . 'clients cl', 'cl.userid = c.client', 'left')
            ->like('c.subject', $q)
            ->limit(5)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = [
                'type'  => 'contract',
                'icon'  => 'fa-solid fa-file-signature',
                'label' => $r['subject'],
                'sub'   => $r['company'],
                'url'   => admin_url('contracts/contract/' . (int) $r['id']),
            ];
        }

        // 9) Expenses
        $rows = $this->db
            ->select('e.id, e.expense_name, e.amount, c.company')
            ->from(db_prefix() . 'expenses e')
            ->join(db_prefix() . 'clients c', 'c.userid = e.clientid', 'left')
            ->like('e.expense_name', $q)->or_like('e.note', $q)
            ->limit(5)->get()->result_array();
        foreach ($rows as $r) {
            $results[] = [
                'type'  => 'expense',
                'icon'  => 'fa-solid fa-receipt',
                'label' => $r['expense_name'] ?: ('Expense #' . $r['id']),
                'sub'   => app_format_money($r['amount'], get_option('default_currency') ?: ''),
                'url'   => admin_url('expenses/list_expenses/' . (int) $r['id']),
            ];
        }

        // 10) Quick actions matching the query
        $actions = $this->_quick_actions();
        foreach ($actions as $a) {
            if (stripos($a['label'], $q) !== false) $results[] = $a;
        }

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($results));
    }

    private function _quick_actions()
    {
        return [
            ['type' => 'action', 'icon' => 'fa-solid fa-plus', 'label' => _l('cmdpal_new_invoice'),  'sub' => '', 'url' => admin_url('invoices/invoice')],
            ['type' => 'action', 'icon' => 'fa-solid fa-plus', 'label' => _l('cmdpal_new_estimate'), 'sub' => '', 'url' => admin_url('estimates/estimate')],
            ['type' => 'action', 'icon' => 'fa-solid fa-plus', 'label' => _l('cmdpal_new_client'),   'sub' => '', 'url' => admin_url('clients/client')],
            ['type' => 'action', 'icon' => 'fa-solid fa-plus', 'label' => _l('cmdpal_new_project'),  'sub' => '', 'url' => admin_url('projects/project')],
            ['type' => 'action', 'icon' => 'fa-solid fa-plus', 'label' => _l('cmdpal_new_task'),     'sub' => '', 'url' => admin_url('tasks')],
            ['type' => 'action', 'icon' => 'fa-solid fa-plus', 'label' => _l('cmdpal_new_lead'),     'sub' => '', 'url' => admin_url('leads')],
            ['type' => 'action', 'icon' => 'fa-solid fa-plus', 'label' => _l('cmdpal_new_ticket'),   'sub' => '', 'url' => admin_url('tickets/ticket')],
            ['type' => 'action', 'icon' => 'fa-solid fa-plus', 'label' => _l('cmdpal_new_expense'),  'sub' => '', 'url' => admin_url('expenses/expense')],
            ['type' => 'nav',    'icon' => 'fa-solid fa-arrow-right', 'label' => _l('cmdpal_go_dashboard'), 'sub' => '', 'url' => admin_url()],
            ['type' => 'nav',    'icon' => 'fa-solid fa-arrow-right', 'label' => _l('cmdpal_go_reports'),   'sub' => '', 'url' => admin_url('reports/sales')],
            ['type' => 'nav',    'icon' => 'fa-solid fa-arrow-right', 'label' => _l('cmdpal_go_settings'),  'sub' => '', 'url' => admin_url('settings')],
        ];
    }
}

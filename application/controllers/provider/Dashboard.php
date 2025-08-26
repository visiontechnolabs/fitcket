<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once(APPPATH . 'core/Provider_Controller.php');

class Dashboard extends Provider_Controller
{

    public function __construct()
    {



        parent::__construct();



       

    }

    public function index()
{
$provider_id = $this->provider['id'] ?? $this->provider['user_id'];

// 1. Total customers (unique)
$this->db->select('COUNT(DISTINCT o.user_id) as total_customers');
$this->db->from('order_items oi');
$this->db->join('orders o', 'o.id = oi.order_id', 'inner');
$this->db->where('oi.provider_id', $provider_id);
$query = $this->db->get();
$result = $query->row();
$data['total_customers'] = $result ? $result->total_customers : 0;

// 2. Total bookings (all)
$this->db->select('COUNT(oi.id) as total_bookings');
$this->db->from('order_items oi');
$this->db->join('orders o', 'o.id = oi.order_id', 'inner');
$this->db->where('oi.provider_id', $provider_id);
$query2 = $this->db->get();
$result2 = $query2->row();
$data['total_bookings'] = $result2 ? $result2->total_bookings : 0;

// 3. Fulfilled payment (completed)
$this->db->select('SUM(o.total) as fulfilled_payment');
$this->db->from('order_items oi');
$this->db->join('orders o', 'o.id = oi.order_id', 'inner');
$this->db->where('oi.provider_id', $provider_id);
$this->db->where('o.status', 'completed');
$query3 = $this->db->get();
$result3 = $query3->row();
$data['fulfilled_payment'] = $result3 && $result3->fulfilled_payment ? $result3->fulfilled_payment : 0;

// 4. Pending payment (not completed)
$this->db->select('SUM(o.total) as pending_payment');
$this->db->from('order_items oi');
$this->db->join('orders o', 'o.id = oi.order_id', 'inner');
$this->db->where('oi.provider_id', $provider_id);
$this->db->where('o.status !=', 'completed');  // everything except completed
$query4 = $this->db->get();
$result4 = $query4->row();
$data['pending_payment'] = $result4 && $result4->pending_payment ? $result4->pending_payment : 0;

// 5. Total payment (sum of both)
$data['total_payment'] = $data['fulfilled_payment'] + $data['pending_payment'];

// 6. Total services
$data['total_service'] = $this->general_model->getCount('service', ['provider_id' => $provider_id]);

// Get monthly bookings for provider
$this->db->select('MONTH(o.created_at) as month, COUNT(oi.id) as total');
$this->db->from('order_items oi');
$this->db->join('orders o', 'o.id = oi.order_id', 'inner');
$this->db->where('oi.provider_id', $provider_id);
$this->db->group_by('MONTH(o.created_at)');
$query = $this->db->get();
$results = $query->result();

$bookings_by_month = array_fill(1, 12, 0); // initialize months 1-12 to 0
foreach ($results as $row) {
    $bookings_by_month[(int)$row->month] = (int)$row->total;
}

$data['bookings_by_month'] = array_values($bookings_by_month); // pass to view

$this->load->view('provider/header');
$this->load->view('provider/dashboard_view', $data);
$this->load->view('provider/footer');

}

}

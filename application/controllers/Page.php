<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once(APPPATH . 'core/User_Controller.php');

class Page extends User_Controller
{

    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {

        $this->load->view('header');
        $this->load->view('about_us');
        $this->load->view('footer');

    }

    public function contact_us()
    {
        $this->load->view('header');
        $this->load->view('contact_us');
        $this->load->view('footer');
    }

    public function terms_condition(){
    $data['page_data'] = $this->general_model->getOne('pages', array('slug' => 'terms-condition'));
// echo "<pre>";
// print_r($data['page_data']);
// die;
        $this->load->view('header');
        $this->load->view('terms_condition',$data);
        $this->load->view('footer');
    }
   public function privacy_policy(){
    $data['page_data'] = $this->general_model->getOne('pages', array('slug' => 'privacy-policy'));

    $this->load->view('header');
    $this->load->view('privacy_policy', $data);
    $this->load->view('footer');
}
    public function refund_policy(){
        $data['page_data'] = $this->general_model->getOne('pages', array('slug' => 'refund-policy'));

        $this->load->view('header');
        $this->load->view('refund_policy',$data);
        $this->load->view('footer');
    }
}
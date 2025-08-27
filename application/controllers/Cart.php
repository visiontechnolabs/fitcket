<?php

defined('BASEPATH') or exit('No direct script access allowed');
require_once(APPPATH . 'core/User_Controller.php');




class Cart extends User_Controller
{

    private $MERCHANT_KEY = "0bFu8Y";
    private $SALT = "QhQBoy3OluMpjZAb804CHRGgRscXpPLO";
    private $PAYU_BASE_URL = "https://secure.payu.in/_payment";

    public function __construct()
    {



        parent::__construct();
        // $method = $this->router->fetch_method();

        // if (!$this->user && $method !== 'payu_callback') {
        //     redirect('login');
        // }


    }

    public function index()
    {
        $this->load->view('header');
        $this->load->view('cart_view');
        $this->load->view('footer');

    }

    public function add_to_cart()
    {
        $data = array(
            'id' => $this->input->post('provider_id'),
            'name' => $this->input->post('provider_name'),
            'image' => $this->input->post('provider_image'),
            'price' => $this->input->post('price'),
            'duration' => $this->input->post('duration'),
            'qty' => $this->input->post('quantity'),
            'start_date' => $this->input->post('start_date')
        );

        $cart = $this->session->userdata('cart_items') ?? [];
        $found = false;

        foreach ($cart as $index => $item) {
            if ($item['id'] == $data['id'] && $item['duration'] == $data['duration']) {
                $cart[$index]['qty'] += $data['qty'];
                $found = true;
                break;
            }
        }

        if (!$found) {
            $cart[] = $data;
        }

        $this->session->set_userdata('cart_items', $cart);

        redirect('cart/view');
    }

    public function view()
    {
        $data['cart_items'] = $this->session->userdata('cart_items');
        $this->load->view('header');
        $this->load->view('cart_view', $data);
        $this->load->view('footer');

    }

    public function remove($index)
    {
        $cart = $this->session->userdata('cart_items');
        unset($cart[$index]);
        $this->session->set_userdata('cart_items', $cart);
        redirect('cart/view');
    }
    public function clear_cart()
    {
        $this->session->unset_userdata('cart_items');
        redirect('cart/view');
    }
    public function increase_qty($provider_id, $duration)
    {
        $cart = $this->session->userdata('cart_items') ?? [];
        foreach ($cart as &$item) {
            if ($item['id'] == $provider_id && $item['duration'] == $duration) {
                $item['qty'] += 1;
            }
        }
        $this->session->set_userdata('cart_items', $cart);
        redirect('cart/view');
    }

    public function decrease_qty($provider_id, $duration)
    {
        $cart = $this->session->userdata('cart_items') ?? [];
        foreach ($cart as &$item) {
            if ($item['id'] == $provider_id && $item['duration'] == $duration && $item['qty'] > 1) {
                $item['qty'] -= 1;
            }
        }
        $this->session->set_userdata('cart_items', $cart);
        redirect('cart/view');
    }
    public function update_cart()
    {
        $provider_id = $this->input->post('provider_id');
        $duration = $this->input->post('duration'); // always coming as 'day'
        $quantity = $this->input->post('quantity');

        $cart = $this->session->userdata('cart_items') ?? [];

        $found = false;
        foreach ($cart as &$item) {
            if ($item['id'] == $provider_id && $item['duration'] == $duration) {
                $item['qty'] = $quantity;
                $found = true;
                break;
            }
        }

        if (!$found) {
            // If not found, add it as new
            $cart[] = [
                'provider_id' => $provider_id,
                'name' => $this->input->post('provider_name'),
                'image' => $this->input->post('provider_image'),
                'price' => $this->input->post('price'),
                'duration' => $duration,
                'qty' => $quantity,
                'start_date' => $this->input->post('start_date')
            ];
        }

        $this->session->set_userdata('cart_items', $cart);

        echo json_encode(['status' => 'success']);
    }
    public function pay()
    {
        $cart_items = $this->session->userdata('cart_items');
        if (!$cart_items || empty($cart_items)) {
            redirect('cart/view');
        }

        // Calculate total
        $subtotal = 0;
        foreach ($cart_items as $item) {
            $subtotal += floatval($item['price']) * intval($item['qty']);
        }
        $total = $subtotal;

        if ($total <= 0) {
            $this->session->set_flashdata('error', 'Invalid payment amount.');
            redirect('cart/view');
        }

        $txnid = 'TXN' . uniqid();
        // $amount = number_format((float)$total, 2, '.', '');
        $amount = "1.00";
        $productinfo = "Cart Payment";
        $email = filter_var($this->user['email'], FILTER_VALIDATE_EMAIL)
            ? trim($this->user['email'])
            : 'test@test.com';
        $phone = preg_replace('/\D/', '', $this->user['mobile']);

        // 1. Save order
        $order_data = [
            'user_id' => $this->user['id'],
            'total' => $amount,
            'txnid' => $txnid,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ];
        $this->db->insert('orders', $order_data);
        $order_id = $this->db->insert_id();

        // 2. Save each cart item
        foreach ($cart_items as $item) {
            $item_data = [
                'order_id' => $order_id,
                'provider_id' => $item['id'],
                'name' => trim($item['name']),
                'image' => $item['image'],
                'price' => $item['price'],
                'duration' => $item['duration'],
                'qty' => $item['qty'],
                'start_date' => $item['start_date']
            ];
            $this->db->insert('order_items', $item_data);
        }

        // Ensure no double spaces in firstname
        $firstname = preg_replace('/\s+/', ' ', trim((string) ($this->user['name'] ?? 'Guest')));

        $udf1 = $udf2 = $udf3 = $udf4 = $udf5 = '';

        $hash_string = $this->MERCHANT_KEY . '|' . $txnid . '|' . $amount . '|' . $productinfo . '|' .
            $firstname . '|' . $email . '|' . $udf1 . '|' . $udf2 . '|' . $udf3 . '|' .
            $udf4 . '|' . $udf5 . '||||||' . $this->SALT;

        $hash = strtolower(hash('sha512', $hash_string));

        // Debug
        log_message('debug', 'PayU Hash String: ' . $hash_string);
        log_message('debug', 'Generated Hash: ' . $hash);
        log_message('debug', 'PayU hash string segment count: ' . count(explode('|', $hash_string)));


        $data = [
            "action" => $this->PAYU_BASE_URL,
            "key" => $this->MERCHANT_KEY,
            "txnid" => $txnid,
            "amount" => $amount,
            "productinfo" => $productinfo,
            "firstname" => $firstname,
            "email" => $email,
            "phone" => $phone,
            "surl" => base_url('cart/payu_callback'),
            "furl" => base_url('cart/payu_callback'),
            "hash" => $hash,
            "service_provider" => "payu_paisa",
            "order_id" => $order_id,
            "udf1" => $udf1,
            "udf2" => $udf2,
            "udf3" => $udf3,
            "udf4" => $udf4,
            "udf5" => $udf5
        ];

        $this->load->view('header');
        $this->load->view('payu_redirect', $data);
        $this->load->view('footer');
    }




    public function payu_callback()
    {
        // Read & log POST
        $posted = $this->input->post(NULL, TRUE); // XSS filtered
        log_message('debug', 'PayU Callback POST Data: ' . json_encode($posted));

        if (empty($posted)) {
            $this->session->set_flashdata('error', 'No response from payment gateway.');
            redirect('cart/view');
            return;
        }

        $status = (string) ($posted['status'] ?? '');
        $txnid = (string) ($posted['txnid'] ?? '');
        $amount = (string) ($posted['amount'] ?? '');
        $productinfo = (string) ($posted['productinfo'] ?? '');
        $firstname = preg_replace('/\s+/', ' ', trim((string) ($posted['firstname'] ?? '')));
        $email = (string) ($posted['email'] ?? '');
        $keyReturned = (string) ($posted['key'] ?? $this->MERCHANT_KEY);
        $posted_hash = (string) ($posted['hash'] ?? '');

        $udf1 = (string) ($posted['udf1'] ?? '');
        $udf2 = (string) ($posted['udf2'] ?? '');
        $udf3 = (string) ($posted['udf3'] ?? '');
        $udf4 = (string) ($posted['udf4'] ?? '');
        $udf5 = (string) ($posted['udf5'] ?? '');

        $additionalCharges = isset($posted['additionalCharges']) ? (string) $posted['additionalCharges'] : '';

        $order = $this->db->get_where('orders', ['txnid' => $txnid])->row();
        if (!$order) {
            log_message('error', 'Order not found for txnid: ' . $txnid);
            $this->session->set_flashdata('error', 'Invalid transaction!');
            redirect('cart/view');
            return;
        }


        $base = $this->SALT . '|' . $status
            . '||||||'                          // exactly 6 pipes after status
            . $udf5 . '|' . $udf4 . '|' . $udf3 . '|' . $udf2 . '|' . $udf1 . '|'
            . $email . '|' . $firstname . '|' . $productinfo . '|' . $amount . '|' . $txnid . '|' . $keyReturned;

        $reverse_hash_string = $additionalCharges !== '' ? ($additionalCharges . '|' . $base) : $base;

        $calculatedHash = strtolower(hash('sha512', $reverse_hash_string));

        // Debug
        log_message('debug', 'Callback Hash String: ' . $reverse_hash_string);
        log_message('debug', 'Calculated Hash: ' . $calculatedHash);
        log_message('debug', 'Received Hash: ' . $posted_hash);
        log_message('debug', 'PayU reverse hash segment count: ' . count(explode('|', $reverse_hash_string)));

        // Verify hash
        if (!hash_equals($posted_hash, $calculatedHash)) {
            log_message('error', 'Hash mismatch on PayU callback for txnid: ' . $txnid);
            $this->db->where('txnid', $txnid)->update('orders', ['status' => 'failed']);
            $this->session->set_flashdata('error', 'Hash mismatch! Payment could not be verified.');
            redirect('cart/view');
            return;
        }

        // Process result
        if (strcasecmp($status, 'success') === 0) {
            $this->db->where('txnid', $txnid)->update('orders', ['status' => 'success']);
            $this->session->unset_userdata('cart_items');
            log_message('info', 'Payment successful for txnid: ' . $txnid);
            log_message('debug', 'Affected rows after update: ' . $this->db->affected_rows());
            log_message('debug', 'Received status: ' . $status);

            $this->session->set_flashdata('success', 'Payment successful! Transaction ID: ' . htmlspecialchars($txnid));
            redirect('cart/success');

        } else {
            $this->db->where('txnid', $txnid)->update('orders', ['status' => 'failed']);
            $this->db->where('order_id', $order->id)->update('order_items', ['status' => 'failed']);
            log_message('info', 'Payment failed for txnid: ' . $txnid . ' with status: ' . $status);
            $this->session->set_flashdata('error', 'Payment failed or cancelled!');
        }

        redirect('cart/view');
    }



public function success() {
    $this->load->view('header');
    $this->load->view('success');
    $this->load->view('footer');
}


}
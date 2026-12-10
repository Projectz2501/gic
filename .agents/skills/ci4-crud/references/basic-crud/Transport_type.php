<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class Transport_type extends BaseController
{
    // controller init
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $router = service('router');
        $router->_module = 'masterdata';
        $router->_submodule = 'transport_type';
    }

    public function index()
    {
        return redirect()->to('transport_type/list');
    }

    public function add()
    {
        // check resources
        if (!has_resource('TRANSPORT_TYPE_ADD')) {
            return redirect()->to('/auth/nopermission');
        }

        // transport_type add post
        if ($this->request->getMethod() == 'post') {
            // get params
            $params = $this->request->getPost();

            // validate params
            if ($this->validation->run($params, 'transport_type')) {

                $fparams = ['code' => null, 'name' => null, 'status_id' => null];
                $fparams = array_intersect_key($params, $fparams);

                // load transport_type
                $transport_type_model = model('TransportType');

                // do transaction
                $db = $transport_type_model->db();
                $db->transStart();

                // insert transport_type
                $transport_type_model->insert($fparams);

                $db->transComplete();
                // get transaction result
                if ($db->transStatus() === TRUE) {
                    session()->setFlashdata('message', ['class' => 'alert-success', 'message' => lang('TransportType.message_inserted')]);
                } else {
                    session()->setFlashdata('message', ['class' => 'alert-danger', 'message' => lang('TransportType.message_failed_insert'), 'icon' => 'bi bi-exclamation-triangle-fill']);
                }
                return redirect()->to('/transport_type/list');
            }
            return redirect()->to('/transport_type/add')->withInput();
        } else {
            // get errors
            $errors = implode("<br/>", $this->validation->getErrors());
            // load form transport_type add
            $frmadd = view('transport_type/frmadd', ['errors' => $errors]);
            return $this->template->render(['content' => $frmadd]);
        }
    }

    public function view($transport_type_id = null)
    {
        // check resources
        if (!has_resource('TRANSPORT_TYPE_VIEW')) {
            return redirect()->to('/auth/nopermission');
        }

        // declare array
        $transport_type = [];
        // load model transport_type
        $transport_type_model = model('TransportType');
        // is the id received valid?
        if ($transport_type_id > 0 && $transport_type = $transport_type_model->get_one((int) $transport_type_id)) {
            // load form view
            $frmview = view('transport_type/frmview', ['transport_type' => $transport_type]);
            return $this->template->render(['content' => $frmview]);
        } else {
            session()->setFlashdata('message', ['class' => 'alert-danger', 'message' => lang('TransportType.message_view_failed'), 'icon' => 'bi bi-exclamation-triangle-fill']);
            return redirect()->to('/transport_type/list');
        }
    }


    public function edit($transport_type_id = null)
    {
        // check resources
        if (!has_resource('TRANSPORT_TYPE_EDIT')) {
            return redirect()->to('/auth/nopermission');
        }

        // load transport_type
        $transport_type_model = model('TransportType');
        if ($this->request->getMethod() == 'post') {
            // get params
            $params = $this->request->getPost();
            // validate params
            if ($this->validation->run($params, 'transport_type')) {
                // choose fields
                $fparams = ['transport_type_id' => null, 'code' => null, 'name' => null, 'status_id' => null];
                $fparams = array_intersect_key($params, $fparams);

                // do transaction
                $db = $transport_type_model->db();
                $db->transStart();
                $transport_type_model->update((int) $fparams['transport_type_id'], $fparams);
                $db->transComplete();
                // get transaction result
                if ($db->transStatus() === TRUE) {
                    session()->setFlashdata('message', ['class' => 'alert-success', 'message' => lang('TransportType.message_updated')]);
                } else {
                    session()->setFlashdata('message', ['class' => 'alert-danger', 'message' => lang('TransportType.message_failed_update'), 'icon' => 'bi bi-exclamation-triangle-fill']);
                }
                // redirect to list
                return redirect()->to('/transport_type/list');
            }
            return redirect()->to('/transport_type/edit/' .  $params['transport_type_id'])->withInput();
        } else {
            if ($transport_type_id > 0) {
                // get transport_type data
                $transport_type = $transport_type_model->get_one($transport_type_id);
                // validate transport_type
                if (empty($transport_type)) {
                    session()->setFlashdata('message', ['class' => 'alert-danger', 'message' => lang('TransportType.message_failed_update'), 'icon' => 'bi bi-exclamation-triangle-fill']);
                    return redirect()->to('/transport_type/list');
                }
                // get errors
                $errors = implode("<br/>", $this->validation->getErrors());
                // load form transport_type edit
                $frmedit = view('transport_type/frmedit', ['transport_type' => $transport_type, 'errors' => $errors]);
                return $this->template->render(['content' => $frmedit]);
            } else {
                session()->setFlashdata('message', ['class' => 'alert-danger', 'message' => lang('TransportType.message_failed_update'), 'icon' => 'bi bi-exclamation-triangle-fill']);
                return redirect()->to('/transport_type/list');
            }
        }
    }

    public function list()
    {
        // check resources
        if (!has_resource('TRANSPORT_TYPE_LIST')) {
            return redirect()->to('/auth/nopermission');
        }
        // get message
        $message = session()->getFlashdata('message');
        // prepare transport_type list
        $list = view('transport_type/list', [
            'message' => $message,
            'statues_js' => status_js()
        ]);
        // show template
        return $this->template->render(['content' => $list]);
    }

    public function delete($transport_type_id = null)
    {
        //check resources
        if (!has_resource('TRANSPORT_TYPE_DEL')) {
            return redirect()->to('/auth/nopermission');
        }

        // validate referer (request by link)
        $referer = $this->request->getServer('HTTP_REFERER');

        if (!empty($referer) && $transport_type_id > 0) {
            // load transport_type model
            $transport_type_model = model('TransportType');

            if ($transport_type_model->delete($transport_type_id)) {
                session()->setFlashdata('message', ['class' => 'alert-success', 'message' => lang('TransportType.message_deleted')]);
            } else {
                session()->setFlashdata('message', ['class' => 'alert-danger', 'message' => lang('TransportType.message_failed_delete'), 'icon' => 'bi bi-exclamation-triangle-fill']);
            }

            return redirect()->to('/transport_type/list');
        } else {
            session()->setFlashdata('message', ['class' => 'alert-danger', 'message' => lang('TransportType.message_failed_delete'), 'icon' => 'bi bi-exclamation-triangle-fill']);
            return redirect()->to('/transport_type/list');
        }
    }

    // list of transport_type (ajax)
    public function ajax_list()
    {
        // check resources
        if (!has_resource('TRANSPORT_TYPE_LIST')) {
            return redirect()->to('/auth/nopermission');
        }
        // list transport_type
        if ($this->request->isAJAX()) {
            // get params
            $limit = $this->request->getPost('length', FILTER_VALIDATE_INT);
            $offset = $this->request->getPost('start', FILTER_VALIDATE_INT);
            $columns = $this->request->getPost('columns');
            $search = $this->request->getPost('search');
            $searchBuilder = $this->request->getPost('searchBuilder');
            $order = $this->request->getPost('order');
            $options = [
                '_search' => $search,
                '_search_builder' => $searchBuilder,
                '_columns' => $columns
            ];
            // get transport_type
            $transport_type_model = model('TransportType');
            $total = $transport_type_model->get_total_records($options);
            $options = array_merge($options, ['_limit' => $limit, '_offset' => $offset, '_order' => $order]);
            $rows = $transport_type_model->get_many($options);
            // initiliaze vars
            $data = ['data' => [], 'recordsTotal' => $total, 'recordsFiltered' => $total];
            // iterate
            foreach ($rows as $row) {
                // declarations
                $options_edit = [];
                $options_del = [];
                $options_view = ['_icon' => 'bi bi-eyeglasses', '_title' => lang('Application.action_view')];
                // actions
                $action_view = has_resource('TRANSPORT_TYPE_VIEW') ? action_link('/transport_type/view/' . $row['transport_type_id'], $options_view) : '';
                $action_edit = has_resource('TRANSPORT_TYPE_EDIT') ? action_edit('/transport_type/edit/' . $row['transport_type_id'], $options_edit) : '';
                $action_del = has_resource('TRANSPORT_TYPE_DEL') ? action_delete('/transport_type/delete/' . $row['transport_type_id'], $options_del) : '';
                // data array for view
                $formated_row = [
                    'transport_type_id' => $row['transport_type_id'],
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'status' => status_badge($row['status_code']),
                    'actions' => group_actions($action_view, $action_edit, $action_del),
                ];
                $data['data'][] = $formated_row;
            }
            // application/json
            return $this->response->setJSON($data);
        }
        return redirect()->to('/');
    }
}

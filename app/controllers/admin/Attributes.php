<?php

use App\core\Controller;
use App\core\Request;
use App\core\Response;
use App\core\Session;

/**
 * TASK_90 — CRUD Thông số kỹ thuật (attributes).
 * Giống danh mục đơn giản nhưng có thêm cột `unit` (đơn vị đo).
 */
class Attributes extends Controller {

    private $__data = [];
    private $__model, $__request, $__response;

    private $routeBase = 'attributes';
    private $labelOne  = 'thông số';
    private $labelMany = 'Thông số kỹ thuật';
    private $viewDir   = 'admin/attributes';

    function __construct(){
        $this->__model    = $this->model('AttributesModel');
        // Nạp để dùng PartsModel::$loaiHang — danh sách loại hàng chỉ khai báo
        // một chỗ duy nhất, thêm loại mới không phải sửa ở đây.
        $this->model('PartsModel');
        $this->__request  = new Request();
        $this->__response = new Response();
    }

    private function baseData(){
        $this->__data['content']['routeBase'] = $this->routeBase;
        $this->__data['content']['labelOne']  = $this->labelOne;
        $this->__data['content']['loaiHang']  = PartsModel::$loaiHang;
    }

    public function index(){
        $this->__data['sub_content'] = $this->viewDir . '/lists';
        $this->__data['page_title']  = $this->labelMany;

        $this->baseData();
        $this->__data['content']['page_name'] = $this->labelMany;
        $this->__data['content']['dataList']  = $this->__model->getLists();
        $this->__data['content']['msg']       = Session::flash('msg');
        $this->__data['content']['msgError']  = Session::flash('msgError');

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function add(){
        $this->__data['sub_content'] = $this->viewDir . '/add';
        $this->__data['page_title']  = 'Thêm ' . $this->labelOne;

        $this->baseData();
        $this->__data['content']['page_name'] = 'Thêm ' . $this->labelOne;
        $this->__data['content']['msg']       = Session::flash('msg');
        $this->__data['content']['errors']    = Session::flash('errors');
        $this->__data['content']['old']       = Session::flash('old');

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function postAdd(){
        $this->applyRules();
        if (!$this->__request->validate()){
            $this->flashErrors();
            $this->__response->redirect('admin/' . $this->routeBase . '/add');
            return;
        }

        $data = $this->buildData();
        if ($data['slug'] === ''){
            $this->flashOne(['slug' => 'Không tự sinh được đường dẫn từ tên. Vui lòng nhập slug thủ công.'], 'add');
            return;
        }
        /* SLUG TỰ SINH THÌ TỰ NÉ TRÙNG. Danh mục chia theo gara từ 08/10/2026
           (migration 000094) nên trùng tên giữa các gara là chuyện thường, mà
           cột `slug` vẫn duy nhất TOÀN BẢNG. Người dùng GÕ TAY slug thì vẫn báo
           trùng — đó là ý định rõ ràng, im lặng đổi là lừa họ. */
        $f = $this->__request->getFields();
        if (empty($f['slug'])) $data['slug'] = $this->__model->slugRanh($data['slug']);

        if (!empty($this->__model->findBySlug($data['slug']))){
            $this->flashOne(['slug' => 'Đường dẫn (slug) này đã tồn tại'], 'add');
            return;
        }

        $this->__model->add($data);
        Session::flash('msg', 'Thêm ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase);
    }

    public function edit($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase);
            return;
        }

        $this->__data['sub_content'] = $this->viewDir . '/edit';
        $this->__data['page_title']  = 'Sửa ' . $this->labelOne;

        $this->baseData();
        $this->__data['content']['page_name'] = 'Sửa ' . $this->labelOne;
        $this->__data['content']['item']      = $item;
        $this->__data['content']['msg']       = Session::flash('msg');
        $this->__data['content']['errors']    = Session::flash('errors');
        $this->__data['content']['old']       = Session::flash('old');

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function postEdit($id){
        if (empty($this->__model->getDetail($id))){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase);
            return;
        }

        $this->applyRules();
        if (!$this->__request->validate()){
            $this->flashErrors();
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
            return;
        }

        $data = $this->buildData();
        if ($data['slug'] === ''){
            $this->flashOne(['slug' => 'Không tự sinh được đường dẫn từ tên. Vui lòng nhập slug thủ công.'], 'edit/' . $id);
            return;
        }
        $f = $this->__request->getFields();
        if (empty($f['slug'])) $data['slug'] = $this->__model->slugRanh($data['slug'], $id);

        $existing = $this->__model->findBySlug($data['slug']);
        if (!empty($existing) && $existing['id'] != $id){
            $this->flashOne(['slug' => 'Đường dẫn (slug) này đã thuộc về bản ghi khác'], 'edit/' . $id);
            return;
        }

        $this->__model->edit($data, $id);
        Session::flash('msg', 'Cập nhật ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase);
    }

    public function delete($id){
        if (empty($this->__model->getDetail($id))){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase);
            return;
        }

        // part_attribute_values ON DELETE CASCADE: giá trị của hàng hoá tự gỡ theo.
        $this->__model->remove($id);
        Session::flash('msg', 'Xoá ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase);
    }

    // ===== Helper =====

    private function applyRules(){
        $this->__request->rules(['name' => 'required|min:1']);
        $this->__request->message([
            'name.required' => 'Tên không được để trống',
            'name.min'      => 'Tên không được để trống',
        ]);
    }

    /**
     * Thông số này áp cho những loại hàng nào (cột SET item_types).
     *
     * Không tick gì -> mặc định CẢ BA. Lưu chuỗi rỗng thì thông số biến mất
     * khỏi mọi form và người tạo không hiểu vì sao vừa tạo xong đã không thấy.
     */
    private function loaiApDung($f){
        $hopLe = array_keys(PartsModel::$loaiHang);
        $chon  = isset($f['item_types']) && is_array($f['item_types'])
               ? array_values(array_intersect($f['item_types'], $hopLe)) : [];

        return implode(',', empty($chon) ? $hopLe : $chon);
    }

    private function buildData(){
        $f = $this->__request->getFields();
        return [
            'name'       => trim($f['name']),
            'slug'       => slugify(!empty($f['slug']) ? $f['slug'] : $f['name']),
            'unit'       => !empty($f['unit']) ? trim($f['unit']) : null,
            'item_types' => $this->loaiApDung($f),
            'sort_order' => isset($f['sort_order']) ? (int) $f['sort_order'] : 0,
            'status'     => !empty($f['status']) ? 1 : 0,
        ];
    }

    private function flashErrors(){
        Session::flash('errors', $this->__request->error());
        Session::flash('old', $this->__request->getFields());
        Session::flash('msgError', 'Vui lòng kiểm tra các lỗi bên dưới');
    }

    private function flashOne($errors, $back){
        Session::flash('errors', $errors);
        Session::flash('old', $this->__request->getFields());
        Session::flash('msgError', 'Vui lòng kiểm tra các lỗi bên dưới');
        $this->__response->redirect('admin/' . $this->routeBase . '/' . $back);
    }
}

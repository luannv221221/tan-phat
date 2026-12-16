<?php
use App\core\Controller;
use App\core\Request;
use App\core\Session;
use App\core\Response;
use App\core\Hash;
use App\core\Cookie;
class Auth extends Controller{

    private $__data = [];
    private $__request, $__response, $__userModel, $__loginTokenModel;

    function __construct(){
        $this->__request = new Request();
        $this->__response = new Response();
        $this->__userModel = $this->model('UsersModel');
        $this->__loginTokenModel = $this->model('LoginToken');
    }

    public function login(){
        $this->__data['sub_content'] = 'auth/login'; //gọi view

        $this->__data['page_title'] = 'Đăng nhập hệ thống';

        //Lấy dữ liệu từ flash data
        $this->__data['content']['msg']      = Session::flash('msg');
        /* Màn đăng nhập chỉ có tin xấu (sai mật khẩu, tài khoản bị khoá) —
           đi đường msgError để khỏi lẫn với khung xanh báo thành công. */
        $this->__data['content']['msgError'] = Session::flash('msgError');
        $this->__data['content']['errors'] = Session::flash('errors');


        $this->render('layouts/auth/master_auth', $this->__data);
    }

    public function postLogin(){

        //xử lý validate
        $this->__request->rules([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $this->__request->message([
            'email.required' => 'Email không được để trống',
            'email.email' => 'Định dạng email không hợp lệ',
            'password.required' => 'Mật khẩu không được để trống'
        ]);

        if ($this->__request->validate()){

            //kiểm tra email và password để xác thực đăng nhập
            $email = $this->__request->getFields()['email'];

            // Truyền mật khẩu THÔ xuống model — model tự verify bằng bcrypt.
            // Bản cũ md5() ở đây rồi so sánh trong SQL; bcrypt có salt nên không làm vậy được.
            $password = $this->__request->getFields()['password'];

            $dataUser = $this->__userModel->checkLogin($email, $password);

            /* TÀI KHOẢN BỊ TẮT (`status` = 0) thì không cho vào.
               Trước 08/10/2026 không ai kiểm cờ này: checkLogin() chỉ verify
               mật khẩu, chỗ này chỉ kiểm gara. Tắt tài khoản ở màn Người dùng
               thì danh sách hiện "Ngừng" mà người đó vẫn đăng nhập bình thường.

               Kiểm SAU khi đúng mật khẩu, và báo đúng lý do: người dùng thật
               cần biết vì sao không vào được, mà kẻ đoán mò thì đã phải có mật
               khẩu đúng mới tới được câu này. */
            if (!empty($dataUser) && !tai_khoan_dang_bat($dataUser)){
                Session::flash('msgError', 'Tài khoản của bạn đã bị tắt. Liên hệ quản trị Tân Phát.');
                $this->__response->redirect('dang-nhap');
            }

            /* Gara độc lập: tài khoản chưa gán gara, hoặc gara đang khoá, thì
               không cho vào. Kiểm SAU khi đúng mật khẩu — kiểm trước là để lộ
               cho người đoán mò biết email nào có tồn tại. */
            if (!empty($dataUser) && !tai_khoan_co_gara($dataUser)){
                Session::flash('msgError', 'Tài khoản chưa được gán công ty, hoặc công ty đang bị khoá. Liên hệ quản trị Tân Phát.');
                $this->__response->redirect('dang-nhap');
            }

            if (!empty($dataUser)){

                // Chống session fixation: cấp session id mới ngay khi đăng nhập.
                // Nếu không, kẻ tấn công ép nạn nhân dùng session id hắn biết trước,
                // đợi nạn nhân đăng nhập rồi dùng lại chính id đó để vào tài khoản.
                Session::regenerate();

                $userId = $dataUser['id'];

                // Bản cũ: md5(uniqid()) — uniqid() dựa trên thời gian nên đoán được.
                $token = Hash::randomToken();

                // Tick "Ghi nhớ đăng nhập" -> token được đo bằng NGÀY thay vì
                // 15 phút không thao tác như mặc định (xem LoginToken::removeExpired).
                $remember = !empty($this->__request->getFields()['remember']);

                $dataToken = [
                    'user_id' => $userId,
                    'token' => $token,
                    'remember' => $remember ? 1 : 0,
                    'create_at' => date('Y-m-d H:i:s'),
                    'client_ip' => get_client_ip()
                ];

                // Cookie giữ BẢN GỐC, CSDL chỉ giữ hash. CSDL lộ thì không ai
                // dựng lại được cookie để vào tài khoản.
                $rawCookie = '';
                if ($remember){
                    $rawCookie = Hash::randomToken();
                    $dataToken['remember_hash'] = hash('sha256', $rawCookie);
                }

                $tokenId = $this->__loginTokenModel->add($dataToken);

                if (!empty($tokenId)){
                    Session::set('dataToken', $tokenId);

                    if ($remember){
                        Cookie::set(LoginToken::REMEMBER_COOKIE, $rawCookie,
                                    LoginToken::REMEMBER_DAYS * 86400);
                    }
                }

            }else{
                Session::flash('msgError', 'Email hoặc mật khẩu không chính xác');
                //$this->__response->redirect();
            }


        }else{
            $errors = $this->__request->error();
            Session::flash('errors', $errors);
            Session::flash('msgError', 'Vui lòng kiểm tra các lỗi bên dưới');
            //$this->__response->redirect();
        }

        $this->__response->redirect();
    }

    public function logout(){
        $tokenId = Session::get('dataToken');
        if (!empty($tokenId)){

            //Xoá login tokem
            $this->__loginTokenModel->remove($tokenId);

            //xoá session
            Session::remove('dataToken');

            Session::remove('dataUser');
        }

        // Không xoá cookie ghi nhớ thì request kế tiếp middleware lại lấy cookie
        // ra khôi phục phiên — bấm Đăng xuất xong vẫn đang đăng nhập.
        Cookie::remove(LoginToken::REMEMBER_COOKIE);

        $this->__response->redirect('dang-nhap');
    }
}
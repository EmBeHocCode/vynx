<?php
 
// Lớp session
// VYNX-FEATURE: ACCOUNT_SECURITY | Wrapper session legacy; không tự kiểm tra mật khẩu, quyền, auth_sessions hoặc hạn thiết bị.
class Session {
    // Hàm bắt đầu session
    public function start()
    {
        // [Mở/khôi phục phiên PHP] PHP dùng ID cookie để đọc dữ liệu session trên server.
        // Mở session không có nghĩa đã đăng nhập; bootstrap còn phải tìm user và kiểm auth_sessions.
        @session_start();
    }
 
    // Hàm lưu session 
    public function send($user){
        // VYNX-FEATURE: AUTH_LOGIN | Chỉ ghi tên user vào PHP session; luồng mới phải dùng vynx_establish_authenticated_session.
        $_SESSION['user'] = $user;
    }
    
    // Hàm lấy dữ liệu session
    public function get(){
        if (isset($_SESSION['user']))
        {
            $user = $_SESSION['user'];
        }else{
            $user = '';
        }
        // [Đọc danh tính tạm từ session] Chuỗi rỗng là chưa có username; không kiểm mật khẩu/quyền ở getter này.
        return $user;
    }
    
    // Hàm xoá session
    public function destroy(){
        // VYNX-FEATURE: AUTH_LOGOUT | Chỉ hủy PHP session; không thay việc thu hồi auth_tokens/auth_sessions trong auth_security.php.
        @session_destroy();
    }
}
 
?>
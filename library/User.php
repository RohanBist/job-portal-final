<?php
class User extends Model
{
    protected $table = "users";
    protected $key = "id";
    protected $field = "*";
    private $_validation = null;

    protected $validationRules = [
        'username'  => ['required' => true, 'minlength' => 3, 'maxlength' => 20, 'label' => 'Username'],
        'email'     => ['required' => true, 'email' => true, 'unique' => 'users.email', 'label' => 'Email'],
        'password'  => ['required' => true, 'minlength' => 6, 'label' => 'Password'],
        'cpassword' => ['required' => true, 'matches' => 'password', 'label' => 'Confirm Password'],
        'usertype'  => ['required' => true, 'label' => 'User Type'],
    ];

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->_validation = new Validation();
        $this->db = $this->getDbConnection();
    }

    protected function getDbConnection()
    {
        return Database::instantiate();
    }

    public function addUser()
    {
        $data['username']  = Request::post('username');
        $data['email']     = Request::post('email');
        $data['password']  = hash::make(Request::post('password'));
        $data['user_type'] = Request::post('user_type');

        $this->_validation->validate($this->validationRules);

        if (!$this->_validation->isValid()) {
            session::put('validationErrors', $this->_validation->getErrors());
            return Redirect::to('admin/add-user/');
        }

        Upload::initialize([
            'upload_size' => 2000000,
            'upload_ext'  => 'jpg|jpeg|png|gif',
            'upload_path' => ROOT . 'admin/Upload/Users/',
        ]);
        $filename = Upload::load($_FILES['uploads']);

        if (!$filename) {
            session::put('validationErrors', Upload::getErrors());
            return Redirect::to('admin/add-user/');
        }

        $data['uploads'] = $filename;
        if ($this->save($data)) {
            session::put('success', 'User Created Successfully');
            return Redirect::to('admin/add-user');
        }
    }

    public function findByEmail($email)
    {
        $result = $this->db->select(
            $this->table,
            'id, username, email, password, user_type, email_verified_at',
            'email = ?',
            [$email],
            'LIMIT 1'
        );
        return $result[0] ?? null;
    }

    public function login()
    {
        // The session is already started in main.php
        $email    = Request::post('email');
        $password = Request::post('password');

        $user = $this->findByEmail($email);

        if (!$user || !password_verify($password, $user->password)) {
            $_SESSION['error'] = 'Invalid email or password';
            $this->safeRedirect('main.php?page=login');
        }

        // Admins sign in through their own page
        if ($user->user_type === 'admin') {
            $this->safeRedirect('admin/index.php');
        }

        // Email must be verified before anyone gets a session
        if (empty($user->email_verified_at)) {
            $_SESSION['pending_verify_email'] = $user->email;
            $this->safeRedirect('main.php?page=verify-email&notice=unverified');
        }

        // New session ID, so an ID known before login is useless
        Session::regenerate();

        $_SESSION['user'] = [
            'id'        => $user->id,
            'username'  => $user->username,
            'email'     => $user->email,
            'user_type' => $user->user_type,
            'logged_in' => true,
        ];

        $this->safeRedirect($user->user_type === 'employer'
            ? 'main.php?page=employer-dashboard'
            : 'main.php?page=home');
    }

    private function safeRedirect($url)
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            header('Location: ' . $url);
        } else {
            echo '<script>window.location.href=' . json_encode($url) . ';</script>';
        }
        exit();
    }
}
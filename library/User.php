<?php
class User extends Model
{
	protected $table = "users";
	protected $key = "id";
	protected $field = "*";
	private $_validation = null;

	protected $validationRules = [
		'username' => [
			'required' => true,
			'minlength' => 3,
			'maxlength' => 20,
			'label' => 'Username', 
		],
		'email' => [
			'required' => true,
			'email' => true,
			'unique' => 'users.email',
			'label' => 'Email',
		],
		'password' => [
			'required' => true,
			'minlength' => 6,
			'label' => 'Password',
		],
		'cpassword' => [
			'required' => true,
			'matches' => 'password',
			'label' => 'Confirm Password',
		],
		'usertype' => [
			'required' => true,
			'label' => 'User Type',
		]
	];

	protected $db;

	public function __construct()
	{	
		parent::__construct();
		$this->_validation = new Validation();
		$this->db = $this->getDbConnection();
	}

	// Add this method to retrieve the DB connection from the parent Model
	protected function getDbConnection()
{
    return Database::instantiate();
}

	public function addUser()
	{
		$data['username'] = Request::post('username');
		$data['email'] = Request::post('email');
		$data['password'] = hash::make(Request::post('password'));
		$data['user_type'] = Request::post('user_type');
		
		try{
			$this->_validation->validate($this->validationRules);
			
			if($this->_validation->isValid()){
			
				$configs['upload_size'] = 2000000;
				$configs['upload_ext'] = 'jpg|jpeg|png|gif';
				$configs['upload_path'] = ROOT.'admin/Upload/Users/';
			
				Upload::initialize($configs);
			
				$filename = Upload::load($_FILES['uploads']);
			
				if($filename){
			
					$data['uploads'] = $filename;

					if($this->save($data)){
						session::put('success','User Created Successfully');
						return Redirect::to('admin/add-user');
					}
				}else{
					session::put('validationErrors',Upload::getErrors());
					return Redirect::to('admin/add-user/');
				}
			}else{
				session::put('validationErrors',$this->_validation->getErrors());
				return Redirect::to('admin/add-user/');
			}
		}catch(Exception $e){
			die($e->getMessage());
		}
	}public function findByEmail($email)
{
    try {
        $result = $this->db->select(
            $this->table, 
            'id, username, email, password, user_type', // Explicitly select needed fields
            'email = ?', 
            [$email], 
            'LIMIT 1'
        );
        return $result[0] ?? null;
    } catch (PDOException $e) {
        // Log error
        error_log("Database error: " . $e->getMessage());
        return null;
    }
}

public function login()
{
    // REMOVE ALL session-related code from here!
    // Session is already started in main.php
    
    $email = Request::post('email');
    $password = Request::post('password');

    // Debug: Check what we're receiving
    error_log("Login attempt for: " . $email);

    $user = $this->findByEmail($email);

    if ($user) {
        error_log("User found: " . $user->email);
        // Debug: Check password verification
        $passwordMatch = password_verify($password, $user->password);
        error_log("Password verification: " . ($passwordMatch ? "SUCCESS" : "FAILED"));
    } else {
        error_log("User not found for email: " . $email);
    }

    if ($user && password_verify($password, $user->password)) {
        // Set comprehensive session data
        $_SESSION['user'] = [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'user_type' => $user->user_type,
            'logged_in' => true
        ];
        
        error_log("Login successful, redirecting...");
        error_log("User type: " . $user->user_type);
        
        // Redirect based on user_type
        if ($user->user_type === 'seeker') {
            $this->safeRedirect('main.php?page=home');
        } elseif ($user->user_type === 'employer') {
            $this->safeRedirect('main.php?page=employer-dashboard');
        } elseif ($user->user_type === 'admin') {
            $this->safeRedirect('main.php?page=dashboard');
        } else {
            $this->safeRedirect('main.php?page=home'); // fallback
        }

    } else {
        $_SESSION['error'] = 'Invalid email or password';
        error_log("Login failed, redirecting to login page");
        $this->safeRedirect('main.php?page=login');
    }
}


    

private function redirectToDashboard($usertype)
{
    $pages = [
        'admin' => 'dashboard',
        'employer' => 'employer-dashboard',
        'seeker' => 'seeker-dashboard'
    ];
    
    $this->safeRedirect('main.php?page=' . ($pages[$usertype] ?? 'login'));
}

private function redirectToLogin()
{
    $this->safeRedirect('main.php?page=login');
}

private function safeRedirect($url)
{
    // Clear any output buffers
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    
    if (!headers_sent()) {
        header('Location: ' . $url);
        exit();
    } else {
        // If headers already sent, use JavaScript redirect
        echo '<script>window.location.href="'.$url.'";</script>';
        exit();
    }
}
	
}		
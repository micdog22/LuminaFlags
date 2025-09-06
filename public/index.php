<?php
require __DIR__ . '/../app/Bootstrap.php';

$config = require __DIR__ . '/../config/config.php';

// Simple flash
$flash = $_SESSION['_flash'] ?? null;
unset($_SESSION['_flash']);
function flash(string $type, string $msg){ $_SESSION['_flash']=['type'=>$type,'msg'=>$msg]; }

// Roteamento básico
$path = request_path();
$method = request_method();

// --------- API ---------
if (str_starts_with($path, '/api/')) {
    $env = param('env', $config['default_env']);

    if ($path === '/api/flags' && $method === 'GET') {
        try {
            $flags = FlagRepo::listByEnv($env);
            json_ok($flags);
        } catch (Throwable $e) {
            json_err($e->getMessage(), 500);
        }
    }

    if (preg_match('#^/api/flags/([a-z0-9\._-]{3,50})$#', $path, $m) && $method==='GET') {
        try {
            $flag = FlagRepo::getOne($m[1], $env);
            if (!$flag) json_err('flag não encontrada', 404);
            json_ok($flag);
        } catch (Throwable $e) {
            json_err($e->getMessage(), 500);
        }
    }

    http_response_code(404);
    exit('Not found');
}

// --------- AUTH ---------
if ($path === '/login') {
    if ($method === 'GET') {
        if (Auth::check()) redirect('/');
        $csrf = Auth::csrfToken($config);
        view('login', compact('csrf','config','flash'));
        exit;
    }
    if ($method === 'POST') {
        Auth::ensureCsrf($config);
        $ok = Auth::login(post('user'), post('pass'), $config);
        if ($ok) {
            flash('ok','Bem-vindo!');
            redirect('/');
        }
        flash('err','Credenciais inválidas');
        redirect('/login');
    }
}

if ($path === '/logout') {
    Auth::logout();
    redirect('/login');
}

// --------- ÁREA LOGADA ---------
if (!Auth::check()) redirect('/login');

// Dashboard
if ($path === '/' && $method === 'GET' && !isset($_GET['new'])) {
    $env   = param('env', $config['default_env']);
    $csrf  = Auth::csrfToken($config);
    try {
        $flags = FlagRepo::listByEnv($env);
    } catch(Throwable $e) {
        $flags = [];
        flash('err', 'Erro ao listar: '.$e->getMessage());
    }
    view('dashboard', compact('config','flash','flags','env','csrf'));
    exit;
}

// Nova Flag (form)
if ($path === '/' && $method === 'GET' && isset($_GET['new'])) {
    $env  = param('env', $config['default_env']);
    $csrf = Auth::csrfToken($config);
    $flag = ['id'=>0,'flag_key'=>'','name'=>'','type'=>'boolean','description'=>'','tags'=>'','valueRaw'=>'','enabled'=>1];
    $is_edit = false;
    view('flag_form', compact('config','flash','flag','csrf','env','is_edit'));
    exit;
}

// Editar (form)
if ($path === '/edit' && $method === 'GET') {
    $id   = (int)param('id','0');
    $env  = param('env', $config['default_env']);
    $csrf = Auth::csrfToken($config);

    // carrega por id (pegando key)
    $conn = DB::conn();
    $row = $conn->querySingle("SELECT * FROM flags WHERE id=$id", true);
    if (!$row) {
        flash('err','Flag não encontrada');
        redirect('/');
    }
    $flag = FlagRepo::getOne($row['flag_key'], $env);
    if (!$flag) {
        // se não existe env row ainda, monta base
        $flag = [
            'id'=>$id,'flag_key'=>$row['flag_key'],'name'=>$row['name'],'type'=>$row['type'],
            'description'=>$row['description'],'tags'=>$row['tags'],
            'env'=>$env,'enabled'=>0,'valueRaw'=>'','value'=>null
        ];
    }
    $is_edit = true;
    view('flag_form', compact('config','flash','flag','csrf','env','is_edit'));
    exit;
}

// Criar
if ($path === '/create' && $method === 'POST') {
    Auth::ensureCsrf($config);
    try {
        $data = [
            'env'       => post('env',$config['default_env']),
            'flag_key'  => post('flag_key'),
            'name'      => post('name'),
            'type'      => post('type'),
            'enabled'   => post('enabled','1')==='1' ? 1 : 0,
            'value'     => post('value',''),
            'description'=> post('description',''),
            'tags'      => post('tags','')
        ];
        $id = FlagRepo::create($data);
        flash('ok','Flag criada com sucesso');
        redirect('/?env='.urlencode($data['env']));
    } catch (Throwable $e) {
        flash('err','Erro: '.$e->getMessage());
        redirect('/?new=1&env='.urlencode(post('env',$config['default_env'])));
    }
}

// Salvar edição
if ($path === '/save' && $method === 'POST') {
    Auth::ensureCsrf($config);
    $id = (int)post('id');
    try {
        $data = [
            'env'       => post('env',$config['default_env']),
            'name'      => post('name'),
            'type'      => post('type'),
            'enabled'   => post('enabled','1')==='1' ? 1 : 0,
            'value'     => post('value',''),
            'description'=> post('description',''),
            'tags'      => post('tags','')
        ];
        FlagRepo::update($id, $data);
        flash('ok','Alterações salvas');
        redirect('/?env='.urlencode($data['env']));
    } catch (Throwable $e) {
        flash('err','Erro: '.$e->getMessage());
        redirect('/edit?id='.$id.'&env='.urlencode(post('env',$config['default_env'])));
    }
}

// Excluir
if ($path === '/delete' && $method === 'POST') {
    Auth::ensureCsrf($config);
    try {
        $id = (int)post('id');
        FlagRepo::delete($id);
        flash('ok','Flag excluída');
    } catch(Throwable $e) {
        flash('err','Erro ao excluir: '.$e->getMessage());
    }
    redirect('/');
}

// 404
http_response_code(404);
echo 'Not Found';

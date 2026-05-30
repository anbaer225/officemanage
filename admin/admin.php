<?php
require('common.php');

if(empty($_GET['a'])){
    if(check_login()){
        header('location:index.php');
        exit();
    }else{
        header('location:login.php');
        exit();
    }
}

if($_GET['a'] == 'tips'){
    if(!check_login()){
        header('location:login.php');
        exit();
    }
    require('tips.php');
    exit();
}


if($_GET['a'] == 'invitation_code_list'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    $page = !empty($_GET['page']) ? intval($_GET['page']) : 0;
    $limit = !empty($_GET['limit']) ? intval($_GET['limit']) : 0;
    $status = !empty($_GET['status']) ? intval($_GET['status']) : 0;
    $keyword = !empty($_GET['keyword']) ? $_GET['keyword'] : '';
    if($page <= 0){
        response(1,"页码必须大于0");
    }
    if($limit <= 0){
        response(1,"每页条数必须大于0");
    }
    $conn = mysql_conn();
    $token = get_ms_token($tenant_id,$client_id,$client_secret);

    // Build query with prepared statements to prevent SQL injection
    $where = '1';
    $params = [];
    $types = '';
    if(!empty($status)){
        if($status == 1){
            $where .= ' AND status=1';
        }
        if($status == 2){
            $where .= ' AND status=0';
        }
    }
    if(!empty($keyword)){
        $where .= " AND (`code` LIKE ? OR `email` LIKE ?)";
        $keyword_param = '%' . $keyword . '%';
        $params[] = $keyword_param;
        $params[] = $keyword_param;
        $types .= 'ss';
    }

    $offset = ($page - 1) * $limit;
    $sql = "SELECT * FROM invitation_code WHERE $where LIMIT ?, ?";
    $params[] = $offset;
    $params[] = $limit;
    $types .= 'ii';

    $stmt = mysqli_prepare($conn, $sql);
    if ($types) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $data = array();
    while($row = mysqli_fetch_assoc($result)){
        $data[] = $row;
    }
    mysqli_stmt_close($stmt);

    foreach($data as $k => $v){
        $data[$k]['create_time'] = date('Y-m-d H:i:s',$v['create_time']);
        $data[$k]['update_time'] = date('Y-m-d H:i:s',$v['update_time']);
        // Sanitize output to prevent XSS
        $data[$k]['email'] = htmlspecialchars($v['email'], ENT_QUOTES, 'UTF-8');
        $data[$k]['code'] = htmlspecialchars($v['code'], ENT_QUOTES, 'UTF-8');
        if($v['email']){
            if(accountenable($v['email'],$token)){
                $data[$k]['accountstatus'] = "正常";
            }
            else{
                $data[$k]['accountstatus'] = "禁止登录";
            }
            $data[$k]['accountskuid'] = accountskuid($v['email'],$token);
        }
    }

    // Count query with prepared statement
    $count_sql = "SELECT COUNT(*) AS `count` FROM invitation_code WHERE $where";
    $count_params = array_slice($params, 0, count($params) - 2);
    $count_types = substr($types, 0, -2);
    $count_stmt = mysqli_prepare($conn, $count_sql);
    if ($count_types) {
        mysqli_stmt_bind_param($count_stmt, $count_types, ...$count_params);
    }
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $count = mysqli_fetch_assoc($count_result);
    mysqli_stmt_close($count_stmt);

    response(0,"获取邀请码列表成功",$data,$count['count']);
}

if($_GET['a'] == 'invitation_code_list_auth'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    $page = !empty($_GET['page']) ? intval($_GET['page']) : 0;
    $limit = !empty($_GET['limit']) ? intval($_GET['limit']) : 0;
    $status = !empty($_GET['status']) ? intval($_GET['status']) : 0;
    $keyword = !empty($_GET['keyword']) ? $_GET['keyword'] : '';
    if($page <= 0){
        response(1,"页码必须大于0");
    }
    if($limit <= 0){
        response(1,"每页条数必须大于0");
    }
    $conn = mysql_conn();
    $token = get_ms_token($tenant_id,$client_id,$client_secret);

    // Build query with prepared statements to prevent SQL injection
    $where = '1';
    $params = [];
    $types = '';
    if(!empty($status)){
        if($status == 1){
            $where .= ' AND status=1';
        }
        if($status == 2){
            $where .= ' AND status=0';
        }
    }
    if(!empty($keyword)){
        $where .= " AND (`code` LIKE ? OR `email` LIKE ?)";
        $keyword_param = '%' . $keyword . '%';
        $params[] = $keyword_param;
        $params[] = $keyword_param;
        $types .= 'ss';
    }

    $offset = ($page - 1) * $limit;
    $sql = "SELECT * FROM invitation_code WHERE $where LIMIT ?, ?";
    $params[] = $offset;
    $params[] = $limit;
    $types .= 'ii';

    $stmt = mysqli_prepare($conn, $sql);
    if ($types) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $data = array();
    while($row = mysqli_fetch_assoc($result)){
        $data[] = $row;
    }
    mysqli_stmt_close($stmt);

    $newdata = array();
    foreach($data as $k => $v){
        if($v['email'] != ''){
            if(accountenable($v['email'],$token)){
                $newdata[$k]['accountstatus'] = "正常";
            }
            else{
                $newdata[$k]['accountstatus'] = "禁止登录";
            }
            $newdata[$k]['accountskuid'] = accountskuid($v['email'],$token);
            $newdata[$k]['email'] = htmlspecialchars($v['email'], ENT_QUOTES, 'UTF-8');
            $newdata[$k]['id'] = intval($v['id']);
        }
    }

    // Count query with prepared statement
    $count_sql = "SELECT COUNT(*) AS `count` FROM invitation_code WHERE $where";
    $count_params = array_slice($params, 0, count($params) - 2);
    $count_types = substr($types, 0, -2);
    $count_stmt = mysqli_prepare($conn, $count_sql);
    if ($count_types) {
        mysqli_stmt_bind_param($count_stmt, $count_types, ...$count_params);
    }
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $count = mysqli_fetch_assoc($count_result);
    mysqli_stmt_close($count_stmt);

    response(0,"获取邀请码列表成功",$newdata,$count['count']);
}

if($_GET['a'] == 'invitation_code_create'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    // CSRF validation for state-changing POST actions
    if (!validate_csrf_token()) {
        response(1,"无效的请求令牌，请刷新页面重试");
    }
    $num = !empty($_POST['num']) ? intval($_POST['num']) : 0;
    if($num <= 0){
        response(1,"数量必须大于0");
    }
    $conn = mysql_conn();
    $i = 0;
    $total = $num;
    $success = 0;
    $error = 0;
    // Use prepared statement for inserts
    $stmt = mysqli_prepare($conn, "INSERT INTO `invitation_code`(`code`, `create_time`, `update_time`, `status`) VALUES (?, ?, ?, 0)");
    while($i < $num){
        $code = get_rand_number($admin['invitation_code_num']);
        $time = time();
        mysqli_stmt_bind_param($stmt, 'sii', $code, $time, $time);
        $result = mysqli_stmt_execute($stmt);
        if(!empty($result)){
            $success++;
        }else{
            $error++;
        }
        $i++;
    }
    mysqli_stmt_close($stmt);
    $data = [
        'total'=>$total,
        'success'=>$success,
        'error'=>$error,
    ];
    response(0,'生成成功',$data);
}

if($_GET['a'] == 'invitation_code_add_account'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    // CSRF validation
    if (!validate_csrf_token()) {
        response(1,"无效的请求令牌，请刷新页面重试");
    }
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    if(is_email($email)){
        $conn = mysql_conn();
        $code = get_rand_number($admin['invitation_code_num']);
        $time = time();

        // Use prepared statement to prevent SQL injection
        $stmt = mysqli_prepare($conn, "SELECT * FROM invitation_code WHERE `email` = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $select = mysqli_stmt_get_result($stmt);
        $sqlrow = mysqli_fetch_assoc($select);
        mysqli_stmt_close($stmt);

        if($sqlrow && $sqlrow['email'] === $email){
        	response(1,'添加失败，该用户已添加！');
        }else{
            $stmt = mysqli_prepare($conn, "INSERT INTO `invitation_code`(`code`, `create_time`, `update_time`, `status`, `email`) VALUES (?, ?, ?, 1, ?)");
            mysqli_stmt_bind_param($stmt, 'siis', $code, $time, $time, $email);
            $result = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
	        if(!empty($result)){
	            response(0,'添加成功');
	        }else{
	            response(1,'添加失败，请重试');
	        }
        }
    }else{
        response(1,'你所填写的邮箱格式不正确，请查看后重试');
    }
}
if($_GET['a'] == 'invitation_code_delete'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    // CSRF validation
    if (!validate_csrf_token()) {
        response(1,"无效的请求令牌，请刷新页面重试");
    }
    $token = get_ms_token($tenant_id,$client_id,$client_secret);
    $user_email = !empty($_POST['email']) ? trim($_POST['email']) : '';
    if($user_email && is_email($user_email)){
        $resultaccount=accountdelete($user_email,$token);
    }else{
        $resultaccount=false;
    }
    $id = !empty($_POST['id']) ? intval($_POST['id']) : 0;
    $conn = mysql_conn();

    // Use prepared statement to prevent SQL injection
    $stmt = mysqli_prepare($conn, "DELETE FROM `invitation_code` WHERE `id` = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    $resultsql = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if(!empty($resultsql)&&$resultaccount){
        response(0,"邀请码删除成功,用户账户删除成功");
    }
    elseif(!empty($resultsql)){
        response(0,"邀请码删除成功,无用户或无权限删除账户");
    }else{
        response(1,"删除失败");
    }
}

if($_GET['a'] == 'invitation_code_activeaccount'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    // CSRF validation
    if (!validate_csrf_token()) {
        response(1,"无效的请求令牌，请刷新页面重试");
    }
    $token = get_ms_token($tenant_id,$client_id,$client_secret);
    $user_email = !empty($_POST['email']) ? trim($_POST['email']) : '';
    if (!is_email($user_email)) {
        response(1,"邮箱格式不正确");
    }
    $result=accountactive($user_email,$token);
    // Sanitize email in response to prevent XSS
    $safe_email = htmlspecialchars($user_email, ENT_QUOTES, 'UTF-8');
    if(!empty($result)){
        response(0,$safe_email."解锁失败");
    }else{
        response(1,$safe_email."解锁成功");
    }
}

if($_GET['a'] == 'invitation_code_accountdelskuistu'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    // CSRF validation
    if (!validate_csrf_token()) {
        response(1,"无效的请求令牌，请刷新页面重试");
    }
    $token = get_ms_token($tenant_id,$client_id,$client_secret);
    $user_email = !empty($_POST['email']) ? trim($_POST['email']) : '';
    if (!is_email($user_email)) {
        response(1,"邮箱格式不正确");
    }
    $result=accountdelskuistu($user_email,$token,$sku_id);
    $safe_email = htmlspecialchars($user_email, ENT_QUOTES, 'UTF-8');
    if(!empty($result)){
        response(0,$safe_email."删除订阅成功");
    }else{
        response(1,$safe_email."删除订阅失败");
    }
}

if($_GET['a'] == 'invitation_code_accountdelskuitea'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    // CSRF validation
    if (!validate_csrf_token()) {
        response(1,"无效的请求令牌，请刷新页面重试");
    }
    $token = get_ms_token($tenant_id,$client_id,$client_secret);
    $user_email = !empty($_POST['email']) ? trim($_POST['email']) : '';
    if (!is_email($user_email)) {
        response(1,"邮箱格式不正确");
    }
    $result=accountdelskuistu($user_email,$token,$sku_id2);
    $safe_email = htmlspecialchars($user_email, ENT_QUOTES, 'UTF-8');
    if(!empty($result)){
        response(0,$safe_email."删除订阅成功");
    }else{
        response(1,$safe_email."删除订阅失败");
    }
}

if($_GET['a'] == 'invitation_code_accountaddskuistu'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    // CSRF validation
    if (!validate_csrf_token()) {
        response(1,"无效的请求令牌，请刷新页面重试");
    }
    $token = get_ms_token($tenant_id,$client_id,$client_secret);
    $user_email = !empty($_POST['email']) ? trim($_POST['email']) : '';
    if (!is_email($user_email)) {
        response(1,"邮箱格式不正确");
    }
    $result=accountaddskuistu($user_email,$token,$sku_id);
    $safe_email = htmlspecialchars($user_email, ENT_QUOTES, 'UTF-8');
    if(!empty($result)){
        response(0,$safe_email."添加订阅成功");
    }else{
        response(1,$safe_email."添加订阅失败");
    }
}

if($_GET['a'] == 'invitation_code_accountaddskuitea'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    // CSRF validation
    if (!validate_csrf_token()) {
        response(1,"无效的请求令牌，请刷新页面重试");
    }
    $token = get_ms_token($tenant_id,$client_id,$client_secret);
    $user_email = !empty($_POST['email']) ? trim($_POST['email']) : '';
    if (!is_email($user_email)) {
        response(1,"邮箱格式不正确");
    }
    $result=accountaddskuistu($user_email,$token,$sku_id2);
    $safe_email = htmlspecialchars($user_email, ENT_QUOTES, 'UTF-8');
    if(!empty($result)){
        response(0,$safe_email."添加订阅成功");
    }else{
        response(1,$safe_email."添加订阅失败");
    }
}

if($_GET['a'] == 'invitation_code_inactiveaccount'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    // CSRF validation
    if (!validate_csrf_token()) {
        response(1,"无效的请求令牌，请刷新页面重试");
    }
    $token = get_ms_token($tenant_id,$client_id,$client_secret);
    $user_email = !empty($_POST['email']) ? trim($_POST['email']) : '';
    if (!is_email($user_email)) {
        response(1,"邮箱格式不正确");
    }
    $result=accountinactive($user_email,$token);
    $safe_email = htmlspecialchars($user_email, ENT_QUOTES, 'UTF-8');
    if(!empty($result)){
        response(0,$safe_email."禁用失败");
    }else{
        response(1,$safe_email."成功禁用");
    }
}

if($_GET['a'] == 'invitation_code_get'){
    if(!check_login()){
        response(1,"登录已失效");
    }
    $nextpages = !empty($_GET['nextpage']) ? $_GET['nextpage'] : 0;
    $page = !empty($_GET['page']) ? intval($_GET['page']) : 0;
    $limit = !empty($_GET['limit']) ? intval($_GET['limit']) : 0;
    if($page <= 0){
        response(1,"页码必须大于0");
    }
    if($limit <= 0){
        response(1,"每页条数必须大于0");
    }
    $token = get_ms_token($tenant_id,$client_id,$client_secret);
    $getaccount = json_decode(accountget($token,$nextpages), true);
    $result = array();
    $result = $getaccount['value'];
    $conn = mysql_conn();
    $data = array();
    foreach($result as $k => $v){
    	try {
    		if($result[$k]['mail'] != ''){
    	        $selectmail = $result[$k]['mail'];
                // Use prepared statement to prevent SQL injection
                $stmt = mysqli_prepare($conn, "SELECT * FROM invitation_code WHERE `email` = ?");
                mysqli_stmt_bind_param($stmt, 's', $selectmail);
                mysqli_stmt_execute($stmt);
                $select = mysqli_stmt_get_result($stmt);
                $sqlrow = mysqli_fetch_assoc($select);
                mysqli_stmt_close($stmt);
                if($sqlrow && $sqlrow['email'] === $selectmail){
                    $status = 0;
                }else{
                    $status = 1;
                }
    			$data[] = array(
	            	'email' => htmlspecialchars($result[$k]['mail'], ENT_QUOTES, 'UTF-8'),
	            	'status'=> $status
	            );
    		}
    	}
	    catch (\Exception $e) {

	    }
    }
    $nextpage = isset($getaccount['@odata.nextLink']) ? $getaccount['@odata.nextLink'] : '';
    getresponse(0,"获取用户列表成功",$data,$nextpage,'10000');
}

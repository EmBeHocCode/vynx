<?php
require dirname(__DIR__) . '/backend/services/forum_admin.php';
set_error_handler(static function ($severity, $message) { throw new ErrorException($message, 0, $severity); });
class ForumAdminFixture {
    public array $post = ['id' => 2, 'user_id' => 8, 'title' => 'Original title', 'content' => 'Original content here', 'category_id' => 1, 'status' => 'published', 'is_pinned' => 0];
    public array $writes = [], $queries = [];
    public bool $categoryExists = true, $postExists = true, $failSave = false;
    public function get_row_safe($sql, $params) {
        $this->queries[] = [$sql, $params];
        return str_contains($sql, 'forum_categories') ? ($this->categoryExists ? ['id' => 1] : false) : ($this->postExists ? $this->post : false);
    }
    public function update_safe($table, $values, $where, $params) {
        if ($this->failSave) return false;
        $this->writes[] = [$table, $values, $where, $params];
        $this->post = array_replace($this->post, $values);
        return true;
    }
}
$db = new ForumAdminFixture();
$input = ['post_id' => '2', 'title' => 'Edited title', 'content' => "Manual content\n\nSecond line <b>literal</b>", 'category_id' => '1', 'status' => 'hidden', 'is_pinned' => '1'];
$checks = [];
try { forum_admin_update_post($db, $input, false); $checks['non-admin rejected'] = false; } catch (RuntimeException $error) { $checks['non-admin rejected'] = !$db->queries && !$db->writes; }
forum_admin_update_post($db, $input, true);
$checks['admin edits same forum row and preserves text'] = $db->post['content'] === $input['content'] && $db->post['status'] === 'hidden' && $db->post['is_pinned'] === 1 && $db->writes[0][3] === [2] && $db->post['user_id'] === 8;
$count = count($db->writes);
forum_admin_update_post($db, $input, true);
$checks['unchanged edit succeeds without write'] = count($db->writes) === $count;
$input['status'] = 'published';
forum_admin_update_post($db, $input, true);
$checks['hidden post can be restored'] = $db->post['status'] === 'published';
foreach (['post_id' => 'bad', 'category_id' => '0', 'status' => 'arbitrary', 'is_pinned' => '9', 'title' => 'short', 'content' => ['array']] as $key => $value) {
    $invalid = array_replace($input, [$key => $value]);
    if ($key === 'title') $invalid[$key] = 'x';
    try { forum_admin_update_post($db, $invalid, true); $checks['invalid ' . $key . ' rejected'] = false; }
    catch (InvalidArgumentException $error) { $checks['invalid ' . $key . ' rejected'] = true; }
}
$db->categoryExists = false;
try { forum_admin_update_post($db, $input, true); $checks['inactive category rejected'] = false; } catch (InvalidArgumentException $error) { $checks['inactive category rejected'] = true; }
$db->categoryExists = true; $db->postExists = false;
try { forum_admin_update_post($db, $input, true); $checks['missing post rejected'] = false; } catch (InvalidArgumentException $error) { $checks['missing post rejected'] = true; }
$db->postExists = true; $db->failSave = true;
try { forum_admin_update_post($db, array_replace($input, ['title' => 'Fail write']), true); $checks['failed update reported'] = false; } catch (RuntimeException $error) { $checks['failed update reported'] = true; }
$root = dirname(__DIR__);
$action = file_get_contents($root . '/backend/controllers/forum/action.php');
$checks['new admin action is behind existing login and CSRF checks'] = strpos($action, 'hash_equals($sessionToken, $csrfToken)') < strpos($action, "if (\$action === 'admin_update_post')");
$checks['owner cannot restore an admin-hidden post'] = str_contains($action, "\$post['status'] === 'hidden'");
$router = file_get_contents($root . '/scripts/windows-php-router.php');
$apache = file_get_contents($root . '/.htaccess');
preg_match_all("~'(#.*?#)' => '([^']+)'~", $router, $routes, PREG_SET_ORDER);
preg_match_all('~href="(/cpanel/[^"<>]*)"~', file_get_contents($root . '/frontend/layouts/admin/sidebar.php'), $links);
foreach (array_unique(array_merge($links[1], ['/cpanel/blog/list', '/cpanel/blog/add'])) as $url) {
    $path = ltrim(parse_url($url, PHP_URL_PATH), '/');
    $valid = false;
    foreach ($routes as $route) if (preg_match($route[1], $path)) { $valid = is_file($root . '/' . explode('?', $route[2])[0]); break; }
    $checks['admin menu has real route and target: ' . $url] = $valid && str_contains($apache, '^' . $path . '$');
}
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);

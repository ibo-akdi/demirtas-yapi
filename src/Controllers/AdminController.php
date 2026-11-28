<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Rbac;
use App\Core\ValidationException;
use App\Import\ImportReport;
use App\Import\LegacyImporter;

final class AdminController extends Controller
{
    public function import(): string
    {
        $runId = (int) ($this->q('run') ?? 0) ?: ImportReport::latestRunId();
        return $this->view('import/index', [
            'title' => 'Eski Veri Aktarımı',
            'run' => $runId ? ImportReport::run($runId) : null,
            'issues' => $runId ? ImportReport::issues($runId, $this->q('sheet') ?: null, $this->q('sev') ?: null) : [],
            'runs' => Db::all('SELECT id, file_name, started_at FROM import_runs ORDER BY id DESC LIMIT 20'),
            'f' => ['sheet' => $this->q('sheet'), 'sev' => $this->q('sev')],
        ]);
    }

    public function runImport(): string
    {
        $path = APP_ROOT . '/data/demirtas_eski_kayitlar.xlsx';
        if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
            if ($_FILES['file']['size'] > 10 * 1024 * 1024 || strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION)) !== 'xlsx') {
                throw new ValidationException('Yalnızca 10 MB altı .xlsx dosyası yüklenebilir.');
            }
            $path = APP_ROOT . '/storage/uploads/import-' . date('Ymd-His') . '.xlsx';
            move_uploaded_file($_FILES['file']['tmp_name'], $path);
        }
        $res = (new LegacyImporter())->run($path, (int) $this->user()['id']);
        return $this->redirect('/import?run=' . $res['run_id'], sprintf('Aktarım tamam: %d yeni, %d güncellenen cari; %d yeni, %d güncellenen ürün.',
            $res['accounts']['inserted'], $res['accounts']['updated'], $res['products']['inserted'], $res['products']['updated']));
    }

    public function importCsv(): string
    {
        $runId = (int) ($this->q('run') ?? 0) ?: ImportReport::latestRunId();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="aktarim-raporu-' . $runId . '.csv"');
        return ImportReport::csv((int) $runId);
    }

    public function audit(): string
    {
        $w = ['1=1'];
        $p = [];
        foreach (['entity' => 'l.entity', 'action' => 'l.action'] as $k => $col) {
            if ($this->q($k)) {
                $w[] = "$col = ?";
                $p[] = $this->q($k);
            }
        }
        if ($this->q('user')) {
            $w[] = 'l.user_id = ?';
            $p[] = (int) $this->q('user');
        }
        return $this->view('admin/audit', ['title' => 'İşlem Kaydı',
            'rows' => Db::all('SELECT l.*, u.full_name FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id WHERE ' . implode(' AND ', $w) . ' ORDER BY l.id DESC LIMIT 300', $p),
            'users' => Db::all('SELECT id, full_name FROM users ORDER BY full_name')]);
    }

    public function users(): string
    {
        return $this->view('admin/users', ['title' => 'Kullanıcılar', 'rows' => Db::all('SELECT id, username, full_name, role, is_active, last_login_at FROM users ORDER BY role, full_name')]);
    }

    public function saveUser(): string
    {
        $username = strtolower((string) $this->p('username'));
        $role = (string) $this->p('role');
        $pass = (string) ($_POST['password'] ?? '');
        if (!preg_match('/^[a-z0-9_.]{3,30}$/', $username) || !isset(Rbac::ROLES[$role])) {
            throw new ValidationException('Kullanıcı adı (3-30 küçük harf/rakam) ve rol zorunlu.');
        }
        if (strlen($pass) < 10 || !preg_match('/\d/', $pass) || !preg_match('/[a-zA-Z]/', $pass)) {
            throw new ValidationException('Parola en az 10 karakter olmalı, harf ve rakam içermeli.');
        }
        $existing = Db::one('SELECT * FROM users WHERE username = ?', [$username]);
        $d = ['full_name' => (string) $this->p('full_name', $username), 'role' => $role, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
              'is_active' => $this->p('is_active') ? 1 : 0];
        if ($existing) {
            Db::update('users', $d, 'id = ?', [$existing['id']]);
            Db::exec('UPDATE api_tokens SET revoked = 1 WHERE user_id = ?', [$existing['id']]);
            Audit::log('update', 'user', $existing['id'], $existing, $d);
        } else {
            $id = Db::insert('users', $d + ['username' => $username]);
            Audit::log('create', 'user', $id, null, $d + ['username' => $username]);
        }
        return $this->redirect('/users', 'Kullanıcı kaydedildi.');
    }

    public function demoRequests(): string
    {
        return $this->view('admin/demo_requests', ['title' => 'Demo Talepleri', 'rows' => Db::all('SELECT * FROM demo_requests ORDER BY id DESC LIMIT 300')]);
    }
}

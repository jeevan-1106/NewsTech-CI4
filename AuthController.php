<?php

namespace App\Controllers;

use App\Models\UserModel;

class AuthController extends BaseController
{
    public function login()
    {
        if (session()->get('user_id')) {
            return redirect()->to($this->homeRouteForRole((string)session()->get('user_role')));
        }

        if ($this->request->is('post')) {
            $rules = [
                'email'    => 'required|valid_email',
                'password' => 'required',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            $email    = strtolower(trim((string)$this->request->getPost('email')));
            $password = (string)$this->request->getPost('password');

            $userModel = new UserModel();
            $user      = $userModel->where('email', $email)->first();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                return redirect()->back()->withInput()->with('error', 'Invalid email or password.');
            }

            session()->regenerate(true);
            session()->set([
                'user_id'    => (int)$user['id'],
                'user_name'  => $user['name'],
                'user_email' => $user['email'],
                'user_role'  => $user['role'],
            ]);

            return redirect()->to($this->homeRouteForRole($user['role']))
                ->with('success', 'Signed in as ' . $user['name'] . ' (' . $user['role'] . ').');
        }

        return view('auth/login', ['pageTitle' => 'Sign In']);
    }

    public function register()
    {
        if (session()->get('user_id')) {
            return redirect()->to('/');
        }

        if ($this->request->is('post')) {
            $rules = [
                'name'             => 'required|min_length[2]|max_length[100]',
                'email'            => 'required|valid_email|is_unique[users.email]',
                'password'         => 'required|min_length[6]',
                'password_confirm' => 'required|matches[password]',
            ];

            if (!$this->validate($rules)) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            $userModel = new UserModel();
            $userModel->insert([
                'name'          => trim((string)$this->request->getPost('name')),
                'email'         => strtolower(trim((string)$this->request->getPost('email'))),
                'password_hash' => password_hash((string)$this->request->getPost('password'), PASSWORD_DEFAULT),
                'role'          => 'reader',
            ]);

            return redirect()->to('/login')->with('success', 'Account created! Please sign in.');
        }

        return view('auth/register', ['pageTitle' => 'Create Account']);
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login')->with('info', 'You have been signed out.');
    }

    private function homeRouteForRole(string $role): string
    {
        return in_array($role, ['reporter', 'editor', 'admin'], true) ? '/admin' : '/';
    }
}

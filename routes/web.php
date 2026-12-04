<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('pages.home');
})->name('home');

Route::get('/menu', function () {
    return view('pages.menu');
})->name('menu');

Route::get('/menu/{id}', function ($id) {
    return view('pages.menu-detail', ['id' => (int) $id]);
})->name('menu.show');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');
Route::get('/login', function () {
    return view('auth.login');
})->name('login');
// Sementara tombol Booking diarahkan ke halaman Masuk dulu
Route::get('/booking', function () {
    return redirect()->route('login');
})->name('booking');

Route::get('/coworking', function () {
    return view('pages.coworking');
})->name('coworking');

Route::get('/coworking/{id}', function ($id) {
    return view('pages.coworking-detail', ['id' => (int) $id]);
})->name('coworking.show');

Route::get('/about', function () {
    return view('pages.about');
})->name('about');

Route::get('/faq', function () {
    return view('pages.faq');
})->name('faq');

// route dashboard customer
Route::get('/dashboard', function () {
    return view('customer.dashboard');
})->name('dashboard');
Route::get('/dashboard/pesan-menu', function () {
    return view('customer.order-menu');
})->name('customer.menu');
Route::get('/dashboard/pesan-ruangan', function () {
    return view('customer.order-space');
})->name('customer.spaces');
Route::get('/dashboard/pesan-ruangan/{id}', function ($id) {
    return view('customer.order-space-detail', ['id' => (int) $id]);
})->name('customer.spaces.detail');
Route::get('/dashboard/pesan-ruangan/{id}/add-on', function ($id) {
    return view('customer.order-space-addon', ['id' => (int) $id]);
})->name('customer.spaces.addon');
Route::get('/dashboard/riwayat-pesanan', function () {
    return view('customer.order-history');
})->name('customer.orders');
Route::get('/dashboard/riwayat-point', function () {
    return view('customer.point-history');
})->name('customer.points');
Route::get('/dashboard/pesan-ruangan', function () {
    return view('customer.order-space');
})->name('customer.spaces');

Route::get('/dashboard/pesan-ruangan/{id}', function ($id) {
    return view('customer.order-space-detail', ['id' => (int) $id]);
})->name('customer.spaces.detail');
// route dashboard customer
Route::get('/dashboard', function () {
    return view('customer.dashboard');
})->name('dashboard');

Route::get('/dashboard/pesan-menu', function () {
    return view('customer.order-menu');
})->name('customer.menu');

Route::get('/dashboard/pesan-ruangan', function () {
    return view('customer.order-space');
})->name('customer.spaces');

Route::get('/dashboard/pesan-ruangan/{id}', function ($id) {
    return view('customer.order-space-detail', ['id' => (int) $id]);
})->name('customer.spaces.detail');

Route::get('/dashboard/pesan-ruangan/{id}/add-on', function ($id) {
    return view('customer.order-space-addon', ['id' => (int) $id]);
})->name('customer.spaces.addon');

Route::get('/dashboard/riwayat-pesanan', function () {
    return view('customer.order-history');
})->name('customer.orders');

Route::get('/dashboard/riwayat-point', function () {
    return view('customer.point-history');
})->name('customer.points');
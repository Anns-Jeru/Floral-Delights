<?php
require __DIR__ . '/includes/bootstrap.php';
if (!is_post()) redirect('index.php#contact');
csrf_verify();

$d = ['name' => post('name'), 'email' => post('email'), 'phone' => post('phone'), 'subject' => post('subject'), 'message' => post('message')];
$errors = [];
if (mb_strlen($d['name']) < 2)                          $errors[] = 'Please enter your name (at least 2 characters).';
if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL))    $errors[] = 'Please enter a valid email address.';
if ($d['phone'] !== '' && !preg_match('/^\d{10}$/', $d['phone'])) $errors[] = 'Phone must be a 10-digit number (or leave it empty).';
if (!in_array($d['subject'], ['Order enquiry', 'Product feedback', 'Delivery issue', 'General question'], true)) $errors[] = 'Please select a subject.';
if (mb_strlen($d['message']) < 10)                      $errors[] = 'Message must be at least 10 characters.';

if ($errors) {
    $_SESSION['contact_errors'] = $errors;
    $_SESSION['contact_old'] = $d;
    redirect('index.php#contact');
}
db()->prepare('INSERT INTO messages (name,email,phone,subject,message) VALUES (?,?,?,?,?)')
    ->execute([$d['name'], $d['email'], $d['phone'] ?: null, $d['subject'], mb_substr($d['message'], 0, 2000)]);
flash('success', 'Thank you! Your message has been sent. We\'ll get back to you soon.');
redirect('index.php#contact');

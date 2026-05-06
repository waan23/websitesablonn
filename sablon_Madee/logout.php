<?php
require_once 'koneksi.php';
session_destroy();
redirect('login.php');

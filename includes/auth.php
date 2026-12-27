<?php

if (session_status() == PHP_SESSION_NONE)
{
    session_start();
}

function is_admin()
{
    if (isset($_SESSION["role"]) && $_SESSION["role"] == "admin")
    {
        return true;
    }
    return false;
}

function require_admin()
{
    if (!is_admin())
    {
        http_response_code(403);
        die("Only administrators can open this page.");
    }
}


function e($text)
{
    return htmlspecialchars($text, ENT_QUOTES);
}


function require_login()
{
    if (!isset($_SESSION["user_id"]))
    {
        header("Location: ../login.php");
        exit;
    }
}

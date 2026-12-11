<?php

function add_action($hook, $callback, $priority = 10, $acceptedArgs = 1)
{
}

function add_filter($hook, $callback, $priority = 10, $acceptedArgs = 1)
{
}

function __($text, $domain = 'default')
{
    return $text;
}

function get_post_meta($postId, $key = '', $single = false)
{
    $meta = RzpTestSuite::current()->postMeta[$postId] ?? array();

    if ($key === '')
    {
        return $meta;
    }

    $values = $meta[$key] ?? array();

    if ($single === true)
    {
        return $values[0] ?? '';
    }

    return $values;
}

function add_post_meta($postId, $key, $value, $unique = false)
{
    RzpTestSuite::current()->postMeta[$postId][$key] = array($value);
}

function delete_post_meta($postId, $key)
{
    unset(RzpTestSuite::current()->postMeta[$postId][$key]);
}

class WP_Error
{
    public function __construct($code = '', $message = '')
    {
    }
}

function register_activation_hook($file, $callback)
{
}

function register_deactivation_hook($file, $callback)
{
}

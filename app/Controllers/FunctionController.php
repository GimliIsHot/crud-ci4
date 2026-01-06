<?php
    namespace App\Controllers;
    
    use App\Controllers\BaseController;

class FunctionController extends BaseController 
{
    public function test_view()
    {
        return view('test_view');
    }
}
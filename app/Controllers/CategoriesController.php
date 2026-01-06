<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class CategoriesController extends BaseController 
{
    public function TakingCategories()
    {
        $categoryModel = new \App\Models\CategoryModel();
        $categoriesData = $categoryModel->findAll();
        $categoryList = [];

        if ($categoriesData) 
        {  
            foreach ($categoriesData as $row) 
            {
                $categoryList[] = $row['category_name'];
            }
            return $this->response->setJSON([
                'error' => false,
                'categories' => array_unique($categoryList)
            ]);
        } 
        else 
        {
            return $this->response->setJSON([
                'error' => true,
                'message' => 'No categories found'
            ]);
        }
    }       
}

<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class PostController extends BaseController 
{  

    public function index() 
    {
        return view('index');
    }

    public function test_view()
    {
        return view('test_view');
    }

    public function deleteSelectedImage($pictureName)
    {   
        $postModel = new \App\Models\PostModel();

        $post = $postModel->where("jsonb_exists(image, '$pictureName')")->first(); //row where the key matches the pictureName
        // šitā miskaste ir sql postgre ("jsonb_exists(image, '$pictureName')")
        
        if ($post)
        {
            unlink('uploads/avatar/' . $pictureName); //deleting the picture from the folder
            $decodedPost = json_decode($post['image'], true) ?: []; //decoding the thing, if nothing then make empty array
            
            foreach($decodedPost as $key => $value)
            {
                if ($key == $pictureName)
                {
                    unset($decodedPost[$key]);
                }
            } 
            $updatedImage = json_encode($decodedPost, true);

            $postModel->update($post['id'], ['image' => $updatedImage]);

            return $this->response->setJSON([
                'error' => false,
                'message' => 'SUCCESS'
            ]);
        }
        else
        {
            return $this->response->setJSON([
                'error' => true,
                'message' => 'error'
            ]);
        }
    }

    //for displaying the images in edit
    public function fetchPostImages($postId)
    {
        $postModel = new \App\Models\PostModel();
        $post = $postModel->find($postId);
        
        if($post)
        {
            $images = json_decode($post['image'], true);
            $categories = json_decode($post['category'], true);
            $tags = json_decode($post['tags'], true);

            return $this->response->setJSON([
                'error' => false,
                'images' => $images,
                'categories' => $categories,
                'tags' => $tags
            ]);
        } 
        else
        {
            return $this->response->setJSON([
                'error' => true,
                'message' => 'no images found, rip'
            ]);
        }
    }

    public function fetchingTags()
    {
        $postModel = new \App\Models\PostModel();
        $posts = $postModel->findAll();

        $categoryModel = new \App\Models\CategoryModel();
        $categories = $categoryModel->findAll();

        $tags_array = []; 
        $categories_array = [];

        if($postModel)
        {
            foreach($posts as $row)
            {
                $tags = json_decode($row['tags']);
                if (is_array($tags)) 
                {
                    $tags_array = array_unique(array_merge($tags_array, $tags));
                }
            }
            if($categories)
            {
                foreach($categories as $category)
                {
                    $categories_array[] = $category['category_name'];
                }
            }


            return $this->response->setJSON([
                'error' => false,
                'tags' => $tags_array,
                'categories' => array_unique($categories_array),
                'message' => 'BABABOE'
            ]);
        } 
        else
        {
            return $this->response->setJSON([
                'error' => true,
                'message' => 'no images found, rip'
            ]);
        }
    }

    // handle add new post ajax request
    public function add() 
    {
        $files = $this->request->getFiles();
        $imageNames = [];
        $imageSubmittedName = [];

        foreach($files['titleimage'] as $i => $file)
        {
            $imageSubmittedName[] = $this->request->getPost('imageName_' . $i);
            log_message('info', 'Image name: ' .$i. ' ' . print_r($imageSubmittedName[$i], true));
        }

        $validation = service('validation'); 
        $validation->setRules([
            'titleimage' => 'uploaded[titleimage]|max_size[titleimage,1024]|is_image[titleimage]|mime_in[titleimage,image/jpg,image/jpeg,image/png]',
        ]);

        if (!$validation->withRequest($this->request)->run()) 
        {
            $errors = $validation->getErrors();
            log_message('error', 'Validation errors: ' . print_r($errors, true));
            return $this->response->setJSON([
                'error' => true,
                'message' => $errors
            ]);
        }

        foreach($files['titleimage'] as $i => $file)
        {
            if (!$file->isValid()) 
            {
                return $this->response->setJSON([
                    'error' => true,
                    'message' => 'One of the files is not valid.'
                ]);
            }

            if ($file->isValid() && !$file->hasMoved()) 
            {
                log_message('info', 'File has not moved: ' . print_r($file, true));
                $imageName = $file->getRandomName(); 
                $file->move('uploads/avatar', $imageName);
                $imageNames[$imageName] = $imageSubmittedName[$i];
            }
        }

        $tags = $this->request->getPost('tags[]');
        $tagarray = [];

        if (!empty($tags))
        {
            foreach($tags as $tag)
            {
                if($tag != null)
                {
                    $tagarray[] = $tag;
                }
            }
        }
        else
        {
            log_message('info', 'tag array is empty '. print_r($tagarray, true));
        }
        log_message('info', 'tag array: '. print_r($tagarray, true));

        $categoryModel = new \App\Models\CategoryModel();
        $categoriesData = $categoryModel->findAll();
        log_message('info', 'DATA FROM DATABASE CONTENTS: ' . print_r($categoriesData, true));
        $categoriesArray = [];
        $submittedCategories = json_decode($this->request->getPost('category'), true);

        // foreach($categoriesData as $row)
        // {
        //     foreach($submittedCategories as $category)
        //     {
        //         if ($category == $row['category_name'])
        //         {
        //             $categoriesArray[] = $row['id']; 
        //         }
        //     }
        // }

        $data = 
        [
            'title' => $this->request->getPost('title'),
            'category' => json_encode($submittedCategories),
            'body' => $this->request->getPost('body'),
            'image' => json_encode($imageNames),
            'created_at' => date('Y-m-d H:i:s'),
            'tags' => json_encode($tagarray)
        ];

        $postModel = new \App\Models\PostModel(); 
        $postModel->save($data);
        return $this->response->setJSON([
            'error' => false,
            'message' => 'Successfully added new post!'
        ]);
        log_message('info', 'SUCCESFULLY ADDED!');
    }

    public function fetch() 
    {
        $postModel = new \App\Models\PostModel();
        $posts = $postModel->findAll();
        $data = '';

        if ($posts) 
        {
            foreach ($posts as $post) 
            {
                $images = json_decode($post['image'], true);

                $data .= '<div class="col-md-4 background-gray shadow container-settings">';

                $imageCount = 0;
                $data .= '<div class="row">'; 

                foreach($images as $image => $name)
                {
                    $data .= '<div class="col-md-6">';

                    $data .= '<img src="uploads/avatar/' . $image . '" class="m-1 img-fluid  shadow">';
                    $data .= '<p class="mx-1 fw-bold">Name: '. $name. '</p>';
                    $data .= '</div>';

                    $imageCount++;

                    if ($imageCount % 2 == 0)
                    {
                        $data .= '</div><div class="row">';
                    }
                }
                $data .= '</div>'; // Close the last row of images

            $category = json_decode($post['category'], true);
            if ($category != null)
            {
                $categoryNames = implode(', ', $category);
            }
            else
            {
                $categoryNames = 'no categories provided';
            }
            $tag = json_decode($post['tags'], true);
            if ($tag != null)
            {
                $tags = implode(', ', $tag);
            }
            else
            {
                $tags = 'no tag provided';
            }
            // Add post details (title, category, etc.)
            $data .= '
                    <div class="card-body ">
                        <div class="nearest_tags_print_thing badge bg-dark">' .'Tags: ' . $tags . '</div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="card-title fs-5 fw-bold">' . $post['title'] . '</div>
                            <div class="nearest_category_print_thing badge bg-dark">' .'Kategorijas: '. $categoryNames . '</div>
                        </div>
                        <p>' . substr($post['body'], 0, 80) . '...</p>
                    </div>
                    <div class="card-footer rounded m-3 d-flex justify-content-between align-items-center">
                        <div class="fst-italic">' . date('d F Y', strtotime($post['created_at'])) . '</div>
                        <div>
                            <a href="#" id="' . $post['id'] . '" data-bs-toggle="modal" data-bs-target="#edit_post_modal" class="btn btn-success btn-sm post_edit_btn">Edit</a>
                            <a href="#" id="' . $post['id'] . '" class="btn btn-danger btn-sm post_delete_btn">Delete</a>
                        </div>
                    </div>';
                
            $data .= '</div>';
            }
            return $this->response->setJSON([
                'error' => false,
                'message' => $data
            ]);
        } 

        else 
        {
            return $this->response->setJSON([
                'error' => false,
                'message' => '<div class="text-secondary text-center fw-bold my-5">No posts found in the database!</div>'
            ]);
        }
    }
    // handle fetch all posts ajax request
   

    // handle edit post ajax request
    public function edit($id = null) 
    {
        $postModel = new \App\Models\PostModel();
        $post = $postModel->find($id);
        return $this->response->setJSON([
            'error' => false,
            'message' => $post
        ]);
    }

    
    // handle update post ajax request
    public function update() 
    {
        $id = $this->request->getPost('id'); //retrieves the id of the post to be updated
        $files = $this->request->getFiles(); 
        $fileNames = [];
        $fileNamesFromUser = [];
        log_message('info', 'RETRIEVED file: ' . print_r($files, true));
        foreach($files['multiplefileedit'] as $i => $name)
        {
            $fileNamesFromUser[] = $this->request->getPost('imageName_' . $i);
            log_message('info', 'PrintingImageName: ' . print_r($fileNamesFromUser[$i], true));

        }

        foreach($files['multiplefileedit'] as $i => $file)
        {
            if ($file->isValid() && !$file->hasMoved())
            {
                $newFileName = $file->getRandomName();
                $file->move('uploads/avatar', $newFileName); //moves the file to the directory with a new name
                $fileNames[$newFileName] = $fileNamesFromUser[$i];
            }
            else
            {
                log_message('error', 'Invalid file: ' . print_r($file, true));
            }
        }

        $oldImages = $this->request->getPost('old_image');
        $oldNames = $this->request->getPost('old_name');
        $merged = [];

        if (!empty($oldImages)) 
        {   
            $keys = array_merge($oldImages, array_keys($fileNames));
            $names = array_merge($oldNames, array_values($fileNames));

            foreach($keys as $i => $key)
            {
                $merged[$key] = $names[$i];
            }
            log_message('info', 'merged: ' . print_r($merged, true));
        }
        else 
        {
            $merged = $fileNames;
        }

        $newCategories = $this->request->getPost('new_categories');
        $oldCategories = $this->request->getPost('old_categories');
        log_message('info', 'OLD CATEGORIES: ' . print_r($oldCategories, true));
        log_message('info', 'NEW CATEGORIES: ' . print_r($newCategories, true));

        if (!empty($oldCategories) || !empty($newCategories))
        {
            $mergedCategories = array_unique(array_merge((array) $oldCategories, (array) $newCategories));
        }
        else
        {
            $mergedCategories = $oldCategories ?? $newCategories;
        }
        if (!empty($mergedCategories))
        {
            $mergedCategories = array_values($mergedCategories); //basically for converting it into array cuz it made it into an object for whatever reason idfk
        }

        $mergedTags = [];
        $oldTags = $this->request->getPost('tags_older');
        $newTags = $this->request->getPost('tags');
        log_message('info', 'OLD TAGS: ' . print_r($oldTags, true));
        log_message('info', 'NEW TAGS: ' . print_r($newTags, true));

        $mergedTags = array_filter(array_merge((array) $oldTags, (array) $newTags));

        if (empty($mergedTags)) 
        {
            log_message('info', 'merged tags is empty');
        }
        log_message('info', 'finished thing: ' .print_r($mergedTags, true));

        $data = 
        [
            'title' => $this->request->getPost('title'),
            'category' => json_encode($mergedCategories),
            'body' => $this->request->getPost('body'),
            'image' => json_encode($merged),
            'updated_at' => date('Y-m-d H:i:s'),
            'tags' => json_encode($mergedTags)
        ];

        $postModel = new \App\Models\PostModel();
        $postModel->update($id, $data);
        return $this->response->setJSON([
            'error' => false,
            'message' => 'Successfully updated post!'
        ]);
    }

    public function delete($id = null) 
    {
        $postModel = new \App\Models\PostModel();   
        $post = $postModel->find($id);
        $images = json_decode($post['image'], true);
        $postModel->delete($id);
        foreach($images as $image => $name)
        {
            unlink('uploads/avatar/' . $image);
        }
        return $this->response->setJSON([
            'error' => false,
            'message' => 'Successfully deleted post!'
        ]);
    }

    public function GatheringAndFetch($url)
    {
        parse_str($url, $queryParams);
        log_message('info', 'Query Parameters: ' . print_r($queryParams, true));
        $tags_array = [];
        $categories_array = [];
        $posts = [];

        if ($queryParams['tags'] != null) 
        {
            $tags_array = explode(',', $queryParams['tags']);
        }
        if ($queryParams['categories'] != null) 
        {
            $categories_array = explode(',', $queryParams['categories']);
        }
        log_message('info', 'tags: ' . print_r($tags_array, true));
        log_message('info', 'categories: ' . print_r($categories_array, true));

        $db = \Config\Database::connect();
        if(empty($tags_array))
        {
            $tags_array = ['NOTHING WAS PROVIDED BAAAAGH'];
        }
        if(empty($categories_array))
        {
            $categories_array = ['NOTHING WAS PROVIDED BAAAAGH'];
        }

        foreach ($tags_array as $tag) 
        {
            $sql_tag = "
                WITH expanded_tags AS 
                (
                    SELECT id, jsonb_array_elements_text(tags) AS post_tag
                    FROM posts
                )
                SELECT DISTINCT posts.*
                FROM posts
                LEFT JOIN expanded_tags ON posts.id = expanded_tags.id
                WHERE expanded_tags.post_tag = ?;
            ";
            $queryResult = $db->query($sql_tag, [$tag]);
            $posts = array_merge($posts, $queryResult->getResultArray());
        }

        foreach ($categories_array as $category) 
        {
            $sql_category = "
                WITH expanded_categories AS 
                (
                    SELECT id, jsonb_array_elements_text(category) AS post_category
                    FROM posts
                )
                SELECT DISTINCT posts.*
                FROM posts
                LEFT JOIN expanded_categories ON posts.id = expanded_categories.id
                WHERE expanded_categories.post_category = ?;
            ";
            $queryResult = $db->query($sql_category, [$category]);
            $posts = array_merge($posts, $queryResult->getResultArray());
        }
        $unique_posts = [];
        foreach ($posts as $post) 
        {
            $unique_posts[$post['id']] = $post;
        }
        $posts = array_values($unique_posts);
        log_message('info', 'Query Result Array: ' . print_r($posts, true));

        if ($posts) 
        {
            $data = '';

            foreach ($posts as $post) 
            {
                $images = json_decode($post['image'], true);

                $data .= '<div class="col-md-4 background-gray shadow container-settings">';

                $imageCount = 0;
                $data .= '<div class="row">';

                foreach ($images as $image => $name) 
                {
                    $data .= '<div class="col-md-6">';
                    $data .= '<img src="uploads/avatar/' . $image . '" class="m-1 img-fluid shadow">';
                    $data .= '<p class="mx-1 fw-bold">Name: ' . $name . '</p>';
                    $data .= '</div>';

                    $imageCount++;

                    if ($imageCount % 2 == 0) 
                    {
                        $data .= '</div><div class="row">';
                    }
                }
                $data .= '</div>'; 

                $category = json_decode($post['category'], true);
                $categoryNames = $category ? implode(', ', $category) : 'no categories provided';

                $tags = json_decode($post['tags'], true);
                $tagNames = $tags ? implode(', ', $tags) : 'no tag provided';

                $data .= '
                    <div class="card-body ">
                        <div class="nearest_tags_print_thing badge bg-dark">' . 'Tags: ' . $tagNames . '</div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="card-title fs-5 fw-bold">' . $post['title'] . '</div>
                            <div class="nearest_category_print_thing badge bg-dark">' . 'Categories: ' . $categoryNames . '</div>
                        </div>
                        <p>' . substr($post['body'], 0, 80) . '...</p>
                    </div>
                    <div class="card-footer rounded m-3 d-flex justify-content-between align-items-center">
                        <div class="fst-italic">' . date('d F Y', strtotime($post['created_at'])) . '</div>
                        <div>
                            <a href="#" id="' . $post['id'] . '" data-bs-toggle="modal" data-bs-target="#edit_post_modal" class="btn btn-success btn-sm post_edit_btn">Edit</a>
                            <a href="#" id="' . $post['id'] . '" class="btn btn-danger btn-sm post_delete_btn">Delete</a>
                        </div>
                    </div>';

                $data .= '</div>';
            }
            
            return $this->response->setJSON([
                'error' => false,
                'data' => $data,
                'message' => 'items found'
            ]);

        } 
        else 
        {
            return $this->response->setJSON([
                'error' => false,
                'data' => '<div class="text-secondary text-center fw-bold my-5">No posts found in the database!</div>',
                'message' => 'no items found'
            ]);
        }
    }
}
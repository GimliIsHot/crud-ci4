<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class PostController extends BaseController {

    public function index() 
    {
        return view('index');
    }

    public function test_view()
    {
        return view('test_view');
    }

    // handle add new post ajax request
    public function add() 
    {
        echo "<script>console.log('ERROR');</script>";
        $files = $this->request->getFiles(); //getfiles() is a method that retrives all files sent via http request mostly from a form submission
        //this->request accesses the current http request 
        $imageNames = [];

        foreach ($files['titleimage'] as $file) //loops over each file uploaded through the titleimage input field.
        {
            if($file->isValid() && !$file->hasMoved()) //isvalid() checks if the file was succesfully uploaded, no errors. !HasMoved() ensures the file hasn't been moved yet to prevent reprocessing. 
            {

                $fileName = $file->getRandomName(); //getRandomName() is used to generate random names to prevent conflict 
                $file->move('uploads/avatar', $fileName);//move() transfers the upload file to a specified destination. Basically it will be stored on the server in uploads/avatar
                $imageNames[] = $fileName;//appending the fileName to the array for database related purposes
            }
        }

        $data = //An array containing the necessary information to create a new post record in the database
        [
            'title' => $this->request->getPost('title'), //retrieves the value of the title field from the POST request.
            'category' => $this->request->getPost('category'), 
            'body' => $this->request->getPost('body'), 
            'image' => json_encode($imageNames),//stores an array of image file names as a JSON-encoded string. This allows multiple images to be associated with a single post.
            'created_at' => date('Y-m-d H:i:s') //Generates the current date and time in the format YYYY-MM-DD HH:MM:SS
        ];

        $validation = service('validation'); //retrieves the validation service provided by CodeIgniter, which is responsible for handling data validation.
        $validation->setRules([
            'titleimage' => 'uploaded[titleimage.*]|max_size[titleimage.*,1024]|is_image[titleimage.*]|mime_in[titleimage.*,image/jpg,image/jpeg,image/png]',
        ]); //.* notation indicates that these rules apply to each file within the titleimage array.

        if (!$validation->withRequest($this->request)->run())  //Passes the current request data to the validation service.
        {
            return $this->response->setJSON([ //sends a JSON response back to the client indicating an error.
                'error' => true, 
                'message' => $validation->getErrors() //Sends the validation errors back to the client in a JSON format. 
            ]);
        } 
        else //if no errors were found
        {
            $postModel = new \App\Models\PostModel(); //creates new postModel
            $postModel->save($data); //saves the data array into the database
            return $this->response->setJSON([ //sends a json response back to the client
                'error' => false,
                'message' => 'Successfully added new post!'
            ]);
        }
    }
    // handle fetch all posts ajax request
    public function fetch() {
        $postModel = new \App\Models\PostModel();
        $posts = $postModel->findAll();
        $data = '';

        if ($posts) {
            foreach ($posts as $post) {
                $data .= '<div class="col-md-4">
                <div class="card shadow-sm">
                  <a href="#" id="' . $post['id'] . '" data-bs-toggle="modal" data-bs-target="#detail_post_modal" class="post_detail_btn"><img src="uploads/avatar/' . $post['image'] . '" class="img-fluid card-img-top"></a>
                  <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                      <div class="card-title fs-5 fw-bold">' . $post['title'] . '</div>
                      <div class="badge bg-dark">' . $post['category'] . '</div>
                    </div>
                    <p>
                      ' . substr($post['body'], 0, 80) . '...
                    </p>
                  </div>
                  <div class="card-footer d-flex justify-content-between align-items-center">
                    <div class="fst-italic">' . date('d F Y', strtotime($post['created_at'])) . '</div>
                    <div>
                      <a href="#" id="' . $post['id'] . '" data-bs-toggle="modal" data-bs-target="#edit_post_modal" class="btn btn-success btn-sm post_edit_btn">Edit</a>

                      <a href="#" id="' . $post['id'] . '" class="btn btn-danger btn-sm post_delete_btn">Delete</a>
                    </div>
                  </div>
                </div>
              </div>';
            }
            return $this->response->setJSON([
                'error' => false,
                'message' => $data
            ]);
        } else {
            return $this->response->setJSON([
                'error' => false,
                'message' => '<div class="text-secondary text-center fw-bold my-5">No posts found in the database!</div>'
            ]);
        }
    }

    // handle edit post ajax request
    public function edit($id = null) {
        $postModel = new \App\Models\PostModel();
        $post = $postModel->find($id);
        return $this->response->setJSON([
            'error' => false,
            'message' => $post
        ]);
    }

    // handle update post ajax request
    public function update() {
        $id = $this->request->getPost('id');
        $file = $this->request->getFile('file');
        $fileName = $file->getFilename();

        if ($fileName != '') {
            $fileName = $file->getRandomName();
            $file->move('uploads/avatar', $fileName);
            if ($this->request->getPost('old_image') != '') {
                unlink('uploads/avatar/' . $this->request->getPost('old_image'));
            }
        } else {
            $fileName = $this->request->getPost('old_image');
        }

        $data = [
            'title' => $this->request->getPost('title'),
            'category' => $this->request->getPost('category'),
            'body' => $this->request->getPost('body'),
            'image' => $fileName,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $postModel = new \App\Models\PostModel();
        $postModel->update($id, $data);
        return $this->response->setJSON([
            'error' => false,
            'message' => 'Successfully updated post!'
        ]);
    }

    // handle delete post ajax request
    public function delete($id = null) {
        $postModel = new \App\Models\PostModel();
        $post = $postModel->find($id);
        $postModel->delete($id);
        unlink('uploads/avatar/' . $post['image']);
        return $this->response->setJSON([
            'error' => false,
            'message' => 'Successfully deleted post!'
        ]);
    }

    // handle fetch post detail ajax request
    public function detail($id = null) {
        $postModel = new \App\Models\PostModel();
        $post = $postModel->find($id);
        return $this->response->setJSON([
            'error' => false,
            'message' => $post
        ]);
    }
}
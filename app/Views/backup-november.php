<!DOCTYPE html>
  <html lang="en">

  <head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD App Using CI 4 and Ajax</title>
    
    <link rel="stylesheet" href="http://localhost/ci_crud_ajax/public/css/custom.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <!-- <script type="text/javascript" src="deps/jquery.min.js"></script> -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" src="deps/underscore.js"></script>
    <script type="text/javascript" src="deps/opt/jsv.js"></script>
    <script type="text/javascript" src="lib/jsonform.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  </head>

  <body>
    <!-- add new post modal start -->
    <div class="modal fade" id="add_post_modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content BIG-MODAL-CONTENT-THING">
          <div class="modal-header">
            <h5 class="modal-title" id="staticBackdropLabel">Add New Post</h5>
            <button type="button" class="btn-close" onclick="removeRemoveButtons()" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form action="#" method="POST" enctype="multipart/form-data" id="add_post_form" novalidate>
          <div id="frames"></div>
          <div class="modal-footer">
              <button type="button" class="close_post_btn btn btn-secondary" data-bs-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary" id="add_post_btn">Add Post</button>
              <button type="button" class="remove_marked_btn btn btn-secondary" id="upload_delete_button" onclick="deleteSelected(this)">Remove Marked</button> 
          </div>
          </form>
          <script>

            JSONForm.fieldTypes['multiplefileupload'] = 
            {
              template: '<input type="file" class="m-3 rounded" multiple id="titleimage" name="titleimage[]">' 
            };

            function add_post()
            {
              $('#add_post_form').jsonForm({
                "schema": 
                {
                  "title": 
                  {
                    "type": "string",
                    "title": "Post Title",
                    "minLength": 1,
                    "invalidMessage": "Post title is required!"
                  },
                  "category": 
                  {
                    "type": "array",
                    "format": "select",
                    "title": "Post Category",
                    "invalidMessage": "Post category is required!",
                    "items": 
                    {
                      "type": "string",
                      "enum": categoriesEnum
                    }
                  },
                  "body": 
                  {
                    "type": "string",
                    "title": "Post Body",
                    "minLength": 1,
                    "format": "textarea",
                    "invalidMessage": "Post body is required!"
                  }
                },
                "form": 
                [
                  {
                    "key": "title",
                    "placeholder": "Title",
                    "htmlClass": "m-3 rounded",
                    "required": true
                  },
                  {
                    "key": "category",
                    "type": "select",
                    "multiple": true,
                    "placeholder": "Select Categories",
                    "htmlClass": "m-3 rounded",
                    "id": "aaaaaAAAAAADASDASDASD",
                    "required": true,
                    "titleMap": {}
                  },
                  {
                    "key": "body",
                    "placeholder": "Body",
                    "type": "textarea",
                    "rows": 4,
                    "htmlClass": "m-3 rounded",
                    "required": true
                  },
                  {
                    "type": "multiplefileupload",
                    "format": "file",
                    "htmlClass": "m-3 rounded",
                    "multiple": true,
                    "required": true
                  }
                ]
              });
              
              $("#aaaaaAAAAAADASDASDASD").select2({
                  placeholder: "Select categories",
                  allowClear: true,
                  minimumResultsForSearch: Infinity,
                  width: '100%',
                  multiple: true,
                  name: "category",
              });

              var titleMap = categoriesEnum.map((category, index) => ({ id: index, text: category }));
              
              for (var a = 0; a < categoriesEnum.length; a++)
              {
                var newOption = new Option(titleMap[a].text, titleMap[a].id, false, false);
                $('#aaaaaAAAAAADASDASDASD').append(newOption).trigger('change');
              }
            }
        </script>
        </div>
      </div>
    </div>
    <!-- add new post modal end -->

    <!-- edit post modal start -->
    <div class="modal fade" id="edit_post_modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content BIG-MODAL-CONTENT-THING">
          <div class="modal-header">
            <h5 class="modal-title" id="staticBackdropLabel">Edit Post</h5>
            <button type="button" class="btn-close" onclick="removeRemoveButtons()" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form action="#" method="POST" enctype="multipart/form-data" id="edit_post_form" novalidate>
            <input type="hidden" name="id" id="pid">
            <div id="frames_for_update"></div>
            <div class="modal-footer">
              <button type="button" class="close_post_btn btn btn-secondary" data-bs-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary" id="edit_post_btn">Update Post</button>
              <button type="button" class="remove_marked_btn btn btn-secondary" id="edit_delete_button" onclick="deleteSelected(this)">Remove Marked</button>
            </div>
          </form> 
          <script type="text/javascript">
          JSONForm.fieldTypes['multiplefileupload2'] = 
            {
              template: '<input type="file" class="m-3 rounded" multiple id="multiplefileedit" name="multiplefileedit[]">' 
            }; 
            
          async function edit_post()
          {
          $('#edit_post_form').jsonForm({
          "schema": 
            {
              "title": 
              {
                "type": "string",
                "title": "Post Title",
                "description": "Title",
                "minLength": 1,
                "invalidMessage": "Post title is required!"
              },
              "category": 
              {
                "type": "array",
                "format": "select",
                "title": "Post Category",
                "invalidMessage": "Post category is required!",
                "items": 
                {
                  "type": "string",
                  "enum": categoriesEnum
                }
              },
              "body": 
              {
                "type": "string",
                "title": "Post Body",
                "description": "Body",
                "minLength": 1,
                "format": "textarea",
                "invalidMessage": "Post body is required!"
              }
            },
            "form": 
              [
              {
                "key": "title",
                "placeholder": "Title",
                "htmlClass": "m-3 rounded",
                "id": "title"
              },
              {
                "key": "category",
                "type": "select",
                "multiple": true,
                "placeholder": "Select Categories",
                "htmlClass": "m-3 rounded",
                "id": "CategorySelectFormThing",
                "required": true,
                "titleMap": 
                {

                }
              },
              {
                "key": "body",
                "placeholder": "Body",
                "type": "textarea",
                "rows": 4,
                "htmlClass": "m-3 rounded",
                "id": "body"
              },
              {
                "type": "multiplefileupload2",  
                "format": "file",
                "htmlClass": "m-3 rounded",
                "multiple": true,  
              }
            ],
          });
          garbage_generating_stuff();
        }

        var oldCategories = [];

        async function helpmeimdying() 
        {
        return new Promise((resolve) => 
        {
          console.log("1");

          $('#edit_post_modal').off('shown.bs.modal').on('shown.bs.modal', function() 
          {
            console.log("2");
            var postId = $('#pid').val();

            $.ajax({
              url: '<?= base_url('post/fetchPostImages') ?>/' + postId,
              method: 'GET',
              success: function(response) 
              {
                console.log("3");
                if (!response.error) 
                {
                  var content = '<div class="item_container">';
                  content += '<p class="preview_item badge bg-dark mx-3">Image Preview</p>';
                  
                  // Process images and categories
                  $.each(response.images, function(image, name) 
                  {
                    var imageUrl = 'uploads/avatar/' + image;
                    content += '<div class="megacoolcontainer">';
                    content += '<img src="' + imageUrl + '" class="mx-2 preview_item img-fluid" alt="Post Image">';
                    content += '<p class="image_preview_thing preview_item badge bg-dark mx-3">Image Name: ' + name + '</p>';
                    content += '<button type="button" class="upload_delete_button m-1 remove_marked_btn btn btn-secondary" onclick="deletePictures(this, \'' + image + '\')">Remove Image</button>';
                    content += '<input type="hidden" class="preview_item" name="old_image[]" value="' + image + '">';
                    content += '<input type="hidden" class="preview_item" name="old_name[]" value="' + name + '">';
                    content += '</div>';
                  });
                  oldCategories = [];
                  $.each(response.categories, function(index, category) 
                  {
                    console.log("RETRIEVED OLD CATEGORIES: ", category);
                    if (!oldCategories.includes(category)) 
                    { // Avoid duplicates in oldCategories
                      oldCategories.push(category);
                    }
                    content += '<input type="hidden" class="old_categories_hidden_input preview_item" name="old_categories[]" value="' + category + '">';
                  });
                  
                  content += '</div>';
                  $('#edit_post_form').append(content);
                } 
                else 
                {
                  console.log(response.message);
                }
                resolve();
                console.log("DONE!");
              }
            });

            $('#edit_post_modal').on('hidden.bs.modal', function() 
            {
              $('#edit_post_form').find('.preview_item').remove();
            });
          });
        });
      };

      $(document).on('click', '.select2-selection__choice__remove', function() 
      {
      console.log("baaaa");
      var selectedItem = $(this).closest('.select2-selection__choice');
      var selectedCategoryName = selectedItem.attr('title');
      console.log("Selected title thing: ", selectedCategoryName);

      $('input[name="old_categories[]"]').each(function() 
      {
          if ($(this).val() === selectedCategoryName) 
          {
              console.log("this. value thing: ", $(this).val());
              $(this).remove();
          }
      });

      oldCategories = oldCategories.filter(function(returnedArray) 
      {
          return returnedArray !== selectedCategoryName; 
      });
      console.log("non trimmed array: ", oldCategories);
    });

      async function garbage_generating_stuff()
        {
          await helpmeimdying();
          console.log("Completed array: ", oldCategories)
          $("#CategorySelectFormThing").select2({
                placeholder: "Select categories",
                allowClear: true,
                minimumResultsForSearch: Infinity,
                width: '100%',
                multiple: true,
                name: "category",
            });

          var titleMap = categoriesEnum.map(category => ({ id: category, text: category }));

          titleMap.forEach(option => 
          {
            var newOption = new Option(option.text, option.id, false, false);
            $('#CategorySelectFormThing').append(newOption);
          });

          var defaultValues = titleMap.filter(option => oldCategories.includes(option.text)).map(option => option.id);
          $('#CategorySelectFormThing').val(defaultValues).trigger('change');
          $('#CategorySelectFormThing').on('change', function() 
          {
            $('input[name="new_categories[]"]').remove();

            $('#CategorySelectFormThing').find(':selected').each(function()
            {
              $('#edit_post_form').append(`<input type="hidden" name="new_categories[]" value="${$(this).val()}">`);
            });
            $('CategorySelectFormThing').trigger('change');
          });
        };
        </script>
        </div>
      </div>
    </div>
    <!-- edit post modal end -->

    <!-- detail post modal start -->
    <div class="modal fade" id="detail_post_modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content BIG-MODAL-CONTENT-THING">
          <div class="modal-header">
            <h5 class="modal-title" id="staticBackdropLabel">Details of Post</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" onclick="removeRemoveButtons()" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <img src="" id="detail_post_image" class="img-fluid">
            <h3 id="detail_post_title" class="mt-3"></h3>
            <h5 id="detail_post_category"></h5>
            <p id="detail_post_body"></p>
            <p id="detail_post_created" class="fst-italic"></p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>
    <!-- detail post modal end -->

    <div class="container">
      <div class="row my-4">
        <div class="col-lg-12">
          <div class="card shadow">
            <div class="card-header d-flex justify-content-between align-items-center">
              <div class="text-secondary fw-bold fs-3">All Posts</div>
              <button class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#add_post_modal">Add New Post</button>
            </div>
            <div class="card-body">
              <div class="row" id="show_posts">
                <h1 class="text-center text-secondary my-5">Posts Loading..</h1>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
      function removeRemoveButtons() 
      {
      document.querySelectorAll(".upload_delete_button").forEach(button => button.remove());
      $('#edit_post_form').children().not('#pid, #frames_for_update, .modal-footer').remove();
      }

      $(function() 
      {
        // add new post ajax request
        $("#add_post_form").submit(function(e) 
        {
          e.preventDefault();
          const formData = new FormData(this);

          var selectedCategories = [];
          $('.select2-selection__choice__display').each(function()
          {
            selectedCategories.push($(this).text());
          });

          formData.append('category', JSON.stringify(selectedCategories));

          if (!this.checkValidity()) 
          {
            e.preventDefault();
            $(this).addClass('was-validated');
          } 
          else 
          {
            $("#add_post_btn").text("Adding...");
            $.ajax({
              url: '<?= base_url('post/add') ?>',
              method: 'post',
              data: formData,
              contentType: false,
              cache: false,
              processData: false,
              dataType: 'json',
              success: function(response) 
              {
                if (response.error) 
                {
                  $("#image").addClass('is-invalid');
                  $("#image").next().text(response.message.image);
                } 
                else 
                {
                  $("#add_post_modal").modal('hide');
                  $("#add_post_form")[0].reset();
                  $("#image").removeClass('is-invalid');
                  $("#image").next().text('');
                  $("#add_post_form").removeClass('was-validated');
                  $("#frames").empty();
                  $("#titleimage").val('');
                  Swal.fire(
                    'Added',
                    response.message,
                    'success'
                  );
                  fetchAllPosts();
                }
                $("#add_post_btn").text("Add Post");
              }
            });
          }
        });

        // edit post ajax request
        $(document).delegate('.post_edit_btn', 'click', function(e) 
        {
          edit_post();
          e.preventDefault();
          const id = $(this).attr('id');
          $.ajax({
            url: '<?= base_url('post/edit/') ?>/' + id,
            method: 'get',
            success: function(response) {
              $("#pid").val(response.message.id);
              $("#old_image").val(response.message.image);
              $("#title").val(response.message.title);
              $("#category").val(response.message.category);
              $("#body").val(response.message.body);
              $("#post_image").html('<img src="<?= base_url('uploads/avatar/') ?>/' + response.message.image + '" class="img-fluid mt-2 img-thumbnail" width="150">');
            }
          });
        });

        // update post ajax request
        $("#edit_post_form").submit(function(e) 
        { 
          e.preventDefault();
          const formData = new FormData(this);
          if (!this.checkValidity()) 
          {
            e.preventDefault();
            $(this).addClass('was-validated');
          } 
          else 
          {
            $("#edit_post_btn").text("Updating...");
            $.ajax({
              url: '<?= base_url('post/update') ?>',
              method: 'post',
              data: formData,
              contentType: false,
              cache: false,
              processData: false,
              dataType: 'json',
              success: function(response) 
              {
                $("#edit_post_modal").modal('hide');
                Swal.fire(
                  'Updated',
                  response.message,
                  'success'
                );
                fetchAllPosts();

                $("#edit_post_form")[0].reset();
                $("#multiplefileedit").val('');
                $("#frames_for_update").empty();
                $("#edit_post_btn").text("Update Post");
                $('#edit_post_form').children().not('#pid, #frames_for_update, .modal-footer').remove();
              }
            });
          }
        });

        // delete post ajax request
        $(document).delegate('.post_delete_btn', 'click', function(e) {
          e.preventDefault();
          const id = $(this).attr('id');
          Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
          }).then((result) => {
            if (result.isConfirmed) {
              $.ajax({
                url: '<?= base_url('post/delete/') ?>/' + id,
                method: 'get',
                success: function(response) {
                  Swal.fire(
                    'Deleted!',
                    response.message,
                    'success'
                  )
                  fetchAllPosts();
                }
              });
            }
          })
        });
        // post detail ajax request
        $(document).delegate('.post_detail_btn', 'click', function(e) {
          e.preventDefault();
          const id = $(this).attr('id');
          $.ajax({
            url: '<?= base_url('post/detail/') ?>/' + id,
            method: 'get',
            dataType: 'json',
            success: function(response) {
              $("#detail_post_image").attr('src', '<?= base_url('uploads/avatar/') ?>/' + response.message.image);
              $("#detail_post_title").text(response.message.title);
              $("#detail_post_category").text(response.message.category);
              $("#detail_post_body").text(response.message.body);
              $("#detail_post_created").text(response.message.created_at);
            }
          });
        });

        // fetch all posts ajax request
        fetchAllPosts() 

        function fetchAllPosts() 
        {
          $.ajax({
            url: '<?= base_url('post/fetch') ?>',
            method: 'get',
            success: function(response) 
            {
              $("#show_posts").html(response.message);
            }
          });
        }
      });


      function deleteSelected(button) 
      {
        if ($(button).attr('id') === 'upload_delete_button')
        {
          var files = $('#titleimage')[0].files; //ignore the 0, its some bs about accessing a dom element that i couldnt wrap my brain around
          var file_array = Array.from(files);
          var checkedBoxes = document.querySelectorAll('#frames .form-check-input:checked');
          removeSelected(files, file_array, checkedBoxes);
        }

        else if ($(button).attr('id') == 'edit_delete_button')
        {
          var files = $('#multiplefileedit')[0].files;
          var file_array = Array.from(files);
          var checkedBoxes = document.querySelectorAll('#frames_for_update .form-check-input:checked');
          removeSelected(files, file_array, checkedBoxes);
        }

        function removeSelected(files, file_array, checkedBoxes)
        {
          checkedBoxes.forEach((checkbox) => 
          {
            var parentDiv = checkbox.closest('.d-flex');
            if (parentDiv) 
            {
              console.log("checkbox: ", checkbox.id);
              var checkboxId = checkbox.id.split('_')[1]; //extract index from the checkbox ID
              //basically we take the checkbox's id and split it at "_" and take the 2nd element of the split which would be the index - imageName_1
              console.log("checkboxId: ",checkboxId);
              file_array.splice(checkboxId, 1); //remove 1 element at the checkboxId index
              parentDiv.remove();
            }
          });
          if ($(this).is('#upload_delete_button')) 
          {
              $('#titleimage')[0].files = newFiles.files;
          } 
          else if ($(this).is('#edit_delete_button')) 
          {
              $('#multiplefileedit')[0].files = newFiles.files;
          }
        }
      };
      
      $(document).ready(function()
        {
          $(document).on('change', '#titleimage, #multiplefileedit', function()
          {
            if ($(this).is('#titleimage')) 
            {
              console.log("FRAMES");
              $("#frames").html(''); 
              for (var i = 0; i < $(this)[0].files.length; i++) 
              {
                var rowHtml = `
                <div class="mx-3 mb-3 d-flex align-items-end"> 
                    <img class="image-preview" src="${window.URL.createObjectURL(this.files[i])}"/>
                    <div class="image_name mx-3">
                        <label for="imageName_${i}">Image Name</label>
                        <input type="text" id="imageName_${i}" name="imageName_${i}" placeholder="Enter image name." class="form-control">
                    </div>
                    <div class="form-check mx-3">
                        <input class="form-check-input" type="checkbox" id="markForDeletion_${i}" name="markForDeletion_${i}">
                        <label class="form-check-label" for="markForDeletion_${i}"> Mark for deletion. </label>
                    </div>
                </div>
                <div class="row"></div>
                `;

                $("#frames").append(rowHtml);
              }
            }
            else if($(this).is('#multiplefileedit')) 
            {
              $("#frames_for_update").html(''); 
              console.log("FRAMES for update");
              for (var i = 0; i < $(this)[0].files.length; i++) 
              {
                var rowHtml = `
                <div class="mx-3 mb-3 d-flex align-items-end"> 
                    <img class="image-preview" src="${window.URL.createObjectURL(this.files[i])}"/>
                    <div class="image_name mx-3">
                        <label for="imageName_${i}">Image Name</label>
                        <input type="text" id="imageName_${i}" name="imageName_${i}" placeholder="Enter image name." class="form-control">
                    </div>
                    <div class="form-check mx-3">
                        <input class="form-check-input" type="checkbox" id="markForDeletion_${i}" name="markForDeletion_${i}">
                        <label class="form-check-label" for="markForDeletion_${i}"> Mark for deletion. </label>
                    </div>
                </div>
                <div class="row"></div>
                `;

                $("#frames_for_update").append(rowHtml);
              }
            }
            else
            {
              console.log("JAMAL")
            }
        });
          $('.close_post_btn').on('click', function(e) 
          {
            $('#edit_post_form').children().not('#pid, #frames_for_update, .modal-footer').remove();
            $('.old_categories_hidden_input').remove();
            $("#frames, #frames_for_update").empty();
            $(".upload_delete_button").remove();
            $("#titleimage, #multiplefileedit").val('');
          });
        });

        function deletePictures(button, image)
        {
          $.ajax({
            url: '<?= base_url('post/deleteSelectedImage') ?>/' + image,
            method: 'GET',
            success: function(answer)
            {
              if(!answer.error)
              {
                console.log("everything ok!");
              }
              else
              {
                console.log("kys");
              }
            }
          })
          var ButtonCall = $(button);  
          var parent = ButtonCall.closest('.megacoolcontainer');
          parent.remove();
        }

        let categoriesEnum = [];
        $(document).ready(function()
        {
          $.ajax({
            url: '<?= base_url('categories/take') ?>',
            method: 'GET',
            dataType: 'json',
            success: function(data) 
            {
              if (!data.error && Array.isArray(data.categories)) 
              {
                categoriesEnum = data.categories;
                console.log('RETRIEVED CATEGORIES: ', data);
                add_post();
              } 
              else 
              {
                console.log('Something went wrong, no longer big guy:', data);
              }
            },
            error: function(error)
            {
              console.log("Error:", error);
            }
          });
        });
    </script>
  </body>
</html>
  <style>
    .image-preview
    {
      radius:2%;
      width: 130px; 
      height: auto; 
      border-radius: 2.5%;
      border-style: solid;
      border-color: gainsboro;
      transition: transform 0.3s ease;
    }
    .image-preview:hover
    {
      transform: scale(1.1);
    }
    .remove_marked_btn
    {
      background-color: #ac4646;
      transition: background-color 0.3s ease, transform 0.3s ease;
    }
    .remove_marked_btn:hover
    {
      background-color:  #923838;
      transform: scale(1.05);
    }

    .select2-container--open .select2-dropdown 
    {
    z-index: 9999 !important; 
    } 

    .select2-container--open .select2-selection__rendered 
    {
        z-index: 9999 !important; 
    }
</style>
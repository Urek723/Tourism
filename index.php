<!DOCTYPE html>
<html lang="en" class="" style="height: auto;">
<?php require_once('config.php'); ?>
<?php require_once('inc/header.php') ?>

<body class="hold-transition layout-top-nav">
    <?php
    $page = isset($_GET['page']) ? $_GET['page'] : 'portal';
    ?>
    <?php require_once('inc/topBarNav.php') ?>

    <?php
    if (!file_exists($page . ".php") && !is_dir($page)) {
        include '404.html';
    } else {
        if ($page == 'packages') {
            include 'packages.php';
        } elseif ($page == 'policy') {
            include 'policy.php';
        } elseif ($page == 'login') {
            include 'login.php';
        } elseif ($page == 'contacts') {
            include 'contacts.php';
        } elseif (is_dir($page)) {
            include $page . '/index.php';
        } else {
            include $page . '.php';
        }
    }
    ?>

    <!-- Floating Chatbot -->
    <div id="chatbot-container" style="z-index: 9999;">
        <!-- Chatbot Toggle Button -->
        <div id="chatbot-toggle" onclick="toggleChatbot()">
            <i class="fas fa-comments"></i>
        </div>

        <!-- Chatbot Window -->
        <div id="chatbot-window">
            <div id="chatbot-header">
                <span>Tupi Assistant</span>
                <button onclick="toggleChatbot()" id="close-chat">&times;</button>
            </div>
            <div id="chatbot-messages">
                <div class="bot-message">
                    <div class="message-content">
                        Hello! I'm Tupi Assistant. How can I help you today?
                    </div>
                </div>
            </div>
            <div id="chatbot-input-container">
                <input type="text" id="chatbot-input" placeholder="Type your message..." onkeypress="handleEnter(event)">
                <button onclick="sendMessage()" id="send-btn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Chatbot Styles -->
    <style>
        #chatbot-container {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        #chatbot-toggle {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #007bff, #0056b3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
            transition: all 0.3s ease;
            animation: pulse 2s infinite;
        }

        #chatbot-toggle:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
        }

        #chatbot-toggle i {
            color: white;
            font-size: 24px;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
            }
            50% {
                box-shadow: 0 4px 20px rgba(0, 123, 255, 0.5);
            }
            100% {
                box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
            }
        }

        #chatbot-window {
            position: absolute;
            bottom: 80px;
            right: 0;
            width: 350px;
            height: 450px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
            display: none;
            flex-direction: column;
            overflow: hidden;
        }

        #chatbot-header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
        }

        #close-chat {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #chatbot-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background: #f8f9fa;
        }

        .user-message, .bot-message {
            margin-bottom: 15px;
            display: flex;
            align-items: flex-start;
        }

        .user-message {
            justify-content: flex-end;
        }

        .message-content {
            max-width: 80%;
            padding: 12px 16px;
            border-radius: 18px;
            font-size: 14px;
            line-height: 1.4;
        }

        .user-message .message-content {
            background: #007bff;
            color: white;
            border-bottom-right-radius: 5px;
        }

        .bot-message .message-content {
            background: white;
            color: #333;
            border: 1px solid #e9ecef;
            border-bottom-left-radius: 5px;
        }

        #chatbot-input-container {
            padding: 20px;
            background: white;
            border-top: 1px solid #e9ecef;
            display: flex;
            gap: 10px;
        }

        #chatbot-input {
            flex: 1;
            padding: 12px 16px;
            border: 1px solid #e9ecef;
            border-radius: 25px;
            outline: none;
            font-size: 14px;
        }

        #chatbot-input:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.1);
        }

        #send-btn {
            width: 45px;
            height: 45px;
            background: #007bff;
            border: none;
            border-radius: 50%;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s ease;
        }

        #send-btn:hover {
            background: #0056b3;
        }

        .typing-indicator {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 18px;
            border-bottom-left-radius: 5px;
            max-width: 80%;
        }

        .typing-dots {
            display: flex;
            gap: 4px;
        }

        .typing-dots span {
            width: 8px;
            height: 8px;
            background: #999;
            border-radius: 50%;
            animation: typing 1.4s infinite ease-in-out;
        }

        .typing-dots span:nth-child(1) { animation-delay: -0.32s; }
        .typing-dots span:nth-child(2) { animation-delay: -0.16s; }

        @keyframes typing {
            0%, 80%, 100% { transform: scale(0.8); opacity: 0.5; }
            40% { transform: scale(1); opacity: 1; }
        }

        /* Mobile responsiveness */
        @media (max-width: 768px) {
            #chatbot-window {
                width: 320px;
                height: 400px;
                bottom: 80px;
                right: -10px;
            }
            
            #chatbot-container {
                bottom: 15px;
                right: 15px;
            }
        }
    </style>

    <script>
        $(function() {
            if ($('header.masthead').length <= 0)
                $('#mainNav').addClass('navbar-shrink');
        })
    </script>

    <?php require_once('inc/footer.php') ?>

    <!-- Confirm Modal -->
    <div class="modal fade text-dark" id="confirm_modal" role='dialog'>
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmation</h5>
                </div>
                <div class="modal-body">
                    <div id="delete_content"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id='confirm' onclick="">Continue</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<div class="modal fade" id="preference_modal" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 600px;">
        <div class="modal-content rounded-0" style="border: none; box-shadow: 0 8px 30px rgba(0,0,0,0.15);">
            <div class="modal-body p-5">
                <div class="text-center mb-4">
                    <h3 style="font-weight: 700; color: #1c1e21;">What are you interested in?</h3>
                    <p style="color: #65676b; font-size: 15px;">Select topics to personalize your experience</p>
                </div>
                <div id="onboard-preference" style="display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin-bottom: 30px;">
                    <?php
                    $cat_query = $conn->query("SELECT * FROM categories ORDER BY name ASC");
                    while ($cat_row = $cat_query->fetch_assoc()):
                        $val = strtolower(str_replace(' ', '_', $cat_row['name']));
                    ?>
                        <input type="checkbox" class="btn-check" id="onboard_<?= $val ?>" name="preference[]" value="<?= $val ?>" autocomplete="off">
                        <label class="btn btn-outline-primary" for="onboard_<?= $val ?>" style="border-radius: 20px; padding: 8px 18px; font-size: 14px;">
                            <?= htmlspecialchars($cat_row['name']) ?>
                        </label>
                    <?php endwhile; ?>
                </div>
                <div class="d-flex justify-content-center gap-3" style="gap: 12px;">
                    <button type="button" class="btn btn-outline-secondary" id="pref-skip-btn" style="width: 120px; border-radius: 6px;">
                        Skip
                    </button>
                    <button type="button" class="btn btn-primary" id="pref-set-btn" style="width: 120px; border-radius: 6px;">
                        Set
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
    <!-- Modal for Forms -->
    <div class="modal fade text-dark rounded-0" id="uni_modal" role='dialog'>
        <div class="modal-dialog modal-md modal-dialog-centered" role="document" style="width: 500px; max-width: 50%;">
            <div class="modal-content rounded-0">
                <div class="modal-header" style="text-align: center; justify-content: center; display: flex;">
                    <h5 class="modal-title" style="margin: 0 auto;"></h5>
                </div>
                <div class="modal-body" style="text-align: center;">
                    <form>
                        <div class="form-group">
                            <input type="text" class="form-control auth-input" placeholder="Sample Input" required>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Viewer Modal -->
    <div class="modal fade text-dark" id="viewer_modal" role='dialog'>
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <button type="button" class="btn-close" data-dismiss="modal"><span class="fa fa-times"></span></button>
                <img src="" alt="">
            </div>
        </div>
    </div>

    <!-- Load Chatbot JavaScript -->
    <script src="chatbot.js"></script>
</body>
<script>
    <?php if (!empty($_SESSION['userdata']['id']) && empty($_SESSION['userdata']['preference'])): ?>
    $(function() {
        $('#preference_modal').modal('show');

        // Toggle active class on checkbox labels
        $('#onboard-preference input[type="checkbox"]').change(function() {
            if ($(this).is(':checked')) {
                $(this).next('label').addClass('active');
            } else {
                $(this).next('label').removeClass('active');
            }
        });

        // SKIP — just redirect
        $('#pref-skip-btn').on('click', function() {
            $('#preference_modal').modal('hide');
            window.location.href = '<?= base_url ?>index.php';
        });

        // SET — save then redirect
        $('#pref-set-btn').on('click', function() {
    var selected = [];
    $('#onboard-preference input[type="checkbox"]:checked').each(function() {
        selected.push($(this).val());
    });

    $.ajax({
        url: '<?= base_url ?>classes/Master.php?f=update_account',
        method: 'POST',
        data: {
            id: '<?= $_SESSION['userdata']['id'] ?>',
            firstname: '<?= $_SESSION['userdata']['firstname'] ?>',
            lastname: '<?= $_SESSION['userdata']['lastname'] ?>',
            username: '<?= $_SESSION['userdata']['username'] ?>',
            preference: selected
        },
        dataType: 'json',
        error: function(err) {
            console.log(err);
            alert_toast('An error occurred', 'error');
        },
        success: function(resp) {
            if (resp.status === 'success') {
                $('#preference_modal').modal('hide');
                window.location.href = '<?= base_url ?>index.php';
            } else {
                alert_toast(resp.msg || 'Failed to save preferences.', 'error');
            }
        }
    });
});
    });
    <?php endif; ?>
</script>
<script>
    $(document).on('show.bs.modal', function() {
        $('body').css('overflow', 'hidden');
        $('#mainNav').removeClass('navbar-shrink');
    });

    $(document).on('hidden.bs.modal', function() {
        $('body').css('overflow', 'auto');
        location.reload();
    });
</script>

</html>
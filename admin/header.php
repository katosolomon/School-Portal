            
            
            <div class="welcome-section py-7 px-2 -z-10 rounded-lg shadow-lg border-teal-600 border relative w-full ">
                <h2 class="text-2xl w-4/6 font-bold "><?php
                session_start();
                echo "$m, ".htmlspecialchars($_SESSION['school_name']); ?>!</h2>
                <p class="w-4/6 min-h-6 text-gray-800"><?php echo $v; ?></p>
                <img class="absolute bottom-0 right-0  w-4/12 max-h-[120%] md:w-3/12" src="../global/<?php echo $img; ?>.svg">
            </div>

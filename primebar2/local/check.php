<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
exit(PHP_VERSION_ID>=80100 && extension_loaded('pdo_mysql') && extension_loaded('sodium') ? 0 : 1);

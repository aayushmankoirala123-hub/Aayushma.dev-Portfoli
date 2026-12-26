<?php

// Edit lab_prints.json for both Laravel and the online print desk. Existing tickets keep their original deal.
return json_decode(file_get_contents(__DIR__.'/lab_prints.json'), true, flags: JSON_THROW_ON_ERROR);

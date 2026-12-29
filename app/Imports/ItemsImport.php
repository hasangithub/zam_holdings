<?php

namespace App\Imports;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class ItemsImport implements ToCollection
{

    public function collection(Collection $rows)
    {

        $currentCategory = null;


        foreach ($rows as $row)
        {


            $colA = trim($row[0] ?? '');
            $colB = trim($row[1] ?? '');
            $colC = trim($row[2] ?? '');



            // skip empty rows

            if (!$colA && !$colB && !$colC) {
                continue;
            }



            /*
            |--------------------------------------------------------------------------
            | CATEGORY ROW
            |--------------------------------------------------------------------------
            */

            if (is_numeric($colA))
            {


                $currentCategory = Category::firstOrCreate(

                    [
                        'name' => $colC
                    ],
                );


                continue;

            }



            /*
            |--------------------------------------------------------------------------
            | ITEM ROW
            |--------------------------------------------------------------------------
            */


            if(str_starts_with($colA,'ZAM-') && $currentCategory)
            {


                Item::firstOrCreate(

                    [
                        'item_code'=>$colA.'-'.$colB
                    ],

                    [

                        'category_id'=>$currentCategory->id,

                        'name'=>$colC,

                        ///'unit'=>'KG',

                        'item_type'=>1

                    ]

                );


            }


        }

    }

}
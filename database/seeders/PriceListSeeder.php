<?php

namespace Database\Seeders;

use App\Models\TestDepartment;
use App\Models\Test;
use Illuminate\Database\Seeder;

class PriceListSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'HEMATOLOGY' => [
                ['Absolute Leucocytes Count (ALC)', 150],
                ['Absolute Eosinophil Count (AEC)', 150],
                ['Absolute Lymphocyte Count', 150],
                ['Absolute Monocytes Count', 150],
                ['Absolute Neutrophil Count', 150],
                ['APTT', 450],
                ['Band Cell', 150],
                ['Band cell for Neutrophil Ratio', 150],
                ['Bleeding Time (BT)', 50],
                ['Blood R/E', 280],
                ['Clotting Time (CT)', 50],
                ['Complete Blood Count (CBC)', 450],
                ['DLC', 150],
                ['DLC of Body Fluid', 200],
                ['ESR', 100],
                ['G6PD', 480],
                ['G6PD.', 480],
                ['Hb%', 100],
                ['MCH', 150],
                ['MCHC', 150],
                ['MCV', 150],
                ['PBS Exam : Study (PBS study)', 350],
                ['PBS Exam: /RBC Morphology', 350],
                ['PBS for MP', 180],
                ['PCV(Hct)', 150],
                ['Platelet Count', 150],
                ['Prothombin Time with INR....', 400],
                ['RBC Count', 150],
                ['RDW (Red cells Distribution Width)', 150],
                ['Reticulocyte Count', 150],
                ['TC', 150],
                ['TC of Body Fluid', 150],
            ],
            'BIOCHEMISTRY' => [
                ['Albumin', 150],
                ['Alkaline Phosphate', 200],
                ['Amylase', 480],
                ['Bilirubin (Direct)', 200],
                ['Bilirubin( Indirect)', 350],
                ['Blood Sugar- Fasting (FBS)', 50],
                ['Blood Sugar- PP (PPBS)', 50],
                ['Blood Sugar- Random (RBS)', 50],
                ['Blood Urea', 180],
                ['Blood Urea Nitrogen', 200],
                ['BUN', 200],
                ['Calcium', 240],
                ['Chloride', 250],
                ['Creatinine', 150],
                ['CRP', 490],
                ['EGFR', 300],
                ['Electrolytes Panel', 900],
                ['GGT', 320],
                ['Globulin', 350],
                ['GLUCOSE TOLERANCE REPORT', 500],
                ['H. Pylori', 500],
                ['HbA1c', 700],
                ['HDL', 350],
                ['LDL', 360],
                ['Lipase', 600],
                ['Lipid Profile', 800],
                ['Liver Function Test (LFT)', 950],
                ['Magnesium', 450],
                ['OGTT (Fasting & after 2hrs PP)', 270],
                ['OGTT (Fasting, After 1 Hours & 2 Hours)', 180],
                ['OGTT / OGCT (After 50 gm of glucose ingestion)', 120],
                ['OGTT / OGCT (After 75 gm of glucose ingestion)', 120],
                ['OGTT(Fasting & 1st ,2nd & 3rd hrs PP)', 400],
                ['OGTT- 50 gm', 120],
                ['OGTT- 75 gm', 120],
                ['Pancreatic Function', 1100],
                ['Potassium', 240],
                ['Renal Function Test (RFT)', 1250],
                ['S. Bilirubin (Direct)', 200],
                ['S. Bilirubin (Total)', 200],
                ['S. Bilirubin Fraction', 350],
                ['S. Protein Fraction', 350],
                ['SGOT (AST)', 180],
                ['SGPT (ALT)', 180],
                ['Sodium', 240],
                ['Total Cholesterol', 200],
                ['Total Protein', 200],
                ['Triglyceride', 230],
                ['Uric acid', 180],
            ],
            'CLINICAL PATHOLOGY' => [
                ['Semen Analysis', 400],
                ['Stool for Fungal Hyphae', 200],
                ['Stool for Occult Blood', 150],
                ['Stool for Occult Blood for 3 days', 400],
                ['Stool for Reducing Substances', 150],
                ['Stool R/E', 150],
                ['Stool R/E for 3 days', 420],
                ['Urine for Creatinine', 190],
                ['Urine for Bence Jones protein', 110],
                ['Urine for Bile Pigment', 80],
                ['Urine for Bile Salt', 80],
                ['Urine for Bile Salt & Bile Pigment', 150],
                ['Urine for Blood', 100],
                ['Urine for Fasting Sugar', 60],
                ['Urine for Fat Globules', 150],
                ['Urine for Haemoglobin', 150],
                ['Urine for HCG', 140],
                ['Urine for MICRO ALBUMIN', 550],
                ['Urine for Porphobilinogen', 150],
                ['Urine for Potassium', 240],
                ['Urine for PP Sugar', 60],
                ['Urine for Protein', 100],
                ['Urine for Pus Cells', 100],
                ['Urine for Reducing Substances', 150],
                ['Urine for Sodium', 240],
                ['Urine for Specific Gravity', 80],
                ['Urine for Sugar (Fasting, P.P)', 100],
                ['Urine for Sugar (PP)', 60],
                ['Urine for Sugar (Random)', 60],
                ['Urine for Urea', 200],
                ['Urine for Uric Acid', 200],
                ['Urine for Urobilinogen', 150],
                ['Urine R/E', 150],
                ['Urine R/E for 3 Days', 400],
            ],
            'MICROBIOLOGY' => [
                ['AFB stain for 2 sample', 400],
                ['AFB stain for 3 sample (Spot, Morning , Morning )', 550],
                ['AFB stain for 3 days sample', 550],
                ['AFB stain for 3 sample (Spot, Morning , Spot )', 550],
                ['AFB Staining', 200],
                ['C/S - Body fluid', 450],
                ['C/S - Stool', 450],
                ['C/S - Urine', 400],
                ['Culture & Sensitivity', 450],
                ['Fungal Stain', 350],
                ["Gram's Stain", 250],
                ['Gram`s Stain', 250],
                ['KLB', 400],
                ['Mantoux Test', 300],
                ['Oral Swab C/S', 450],
                ['Pus C/S', 450],
                ['Sputum C/S', 450],
                ['Sputum for AFB', 200],
                ['Sputum for AFB 2 sample', 400],
                ['Sputum for AFB 3 sampl', 600],
                ['Thorat Swab C/S', 450],
            ],
            'SEROLOGY & IMMUNOLOGY' => [
                ['ASO Titre', 490],
                ['Blood Group (ABO & RH)', 80],
                ['Dengue Test', 1300],
                ['ENTEROCHECK', 350],
                ['HbSAg', 400],
                ['HCV', 480],
                ['HIV 1 & 2', 350],
                ['PF/PV (MP Rapid Test)', 450],
                ['RA Factor', 490],
                ['Retro Virus 1 & 2', 500],
                ['Rh Factor', 490],
                ['S. Typhi IgM', 350],
                ['S. Typhi IgG & IgM', 350],
                ['Salmonella Typhi', 350],
                ['Serum IgE', 750],
                ['VDRL (Rapid Test)', 350],
                ['Widal Test (Slide Method)', 300],
                ['WIDAL TEST (TUBE DILUTION)', 350],
            ],
            'HORMONES' => [
                ['Free T3', 600],
                ['Free T4', 600],
                ['S. Prolactin', 600],
                ['T3', 350],
                ['T4', 350],
                ['Thyroid Profile (TSH, T3 & T4)', 850],
                ['TSH', 350],
            ],
            'RADIOLOGY' => [
                ['USG OF WHOLE ABDOMEN', 1000],
                ['USG OF UPPER ABDOMEN', 800],
                ['USG OF LOWER ABDOMEN', 800],
                ['USG OF KUB', 800],
                ['USG OF NECK', 900],
                ['USG OF PREGNANCY /GRAVID UTERUS', 800],
                ['USG OF SOFT TISSUE', 800],
                ['CHEST PA VIEW', 300],
                ['CHEST AP VIEW', 300],
                ['X RAY ELBOE/WRIST/ ANKLE / FOOT/ WRIST /SHOULDER etc. AP VIEW', 300],
                ['X RAY ELBOE/WRIST/ANKLE/FOOT/WRIST ETC AP/LAT VIEW', 450],
                ['USG OF SCROTUM', 900],
            ]
        ];

        foreach ($data as $deptName => $tests) {
            $deptCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $deptName), 0, 4));
            $department = TestDepartment::firstOrCreate(
                ['name' => $deptName],
                [
                    'code' => $deptCode,
                    'is_active' => true,
                ]
            );

            foreach ($tests as $testInfo) {
                $testName = trim($testInfo[0]);
                $price = $testInfo[1];

                $exists = Test::where('test_name', 'like', $testName)->exists();
                if ($exists) {
                    continue;
                }

                $baseCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $testName), 0, 5));
                $code = $baseCode . '-' . rand(100, 999);
                while (Test::where('test_code', $code)->exists()) {
                    $code = $baseCode . '-' . rand(100, 999);
                }

                Test::create([
                    'test_department_id' => $department->id,
                    'test_name'          => $testName,
                    'test_code'          => $code,
                    'price'              => $price,
                    'is_active'          => true,
                    'report_type'        => 'standard',
                    'test_type'          => 'single',
                ]);
            }
        }
    }
}

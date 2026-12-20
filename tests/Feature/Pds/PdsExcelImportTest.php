<?php

use App\Services\PdsExcelImportService;
use App\Support\XlsxReader;
use Illuminate\Http\UploadedFile;

const PDS_TEMPLATE = __DIR__.'/../../../Files/CS Form No. 212 Revised 2026 Personal Data Sheet PDS.xlsx';

/**
 * Fill cells of the OFFICIAL blank form, the way Excel would, and return the path of the new .xlsx.
 * Every address must already exist as a cell in the template: that is what keeps the import map honest.
 *
 * @param  array<int, array<string, string|bool|int>>  $cells  sheet number (1 = C1) => address => value (true/false = tick box)
 */
function filledPds(array $cells): string
{
    $path = tempnam(sys_get_temp_dir(), 'pds').'.xlsx';
    copy(PDS_TEMPLATE, $path);

    $zip = new ZipArchive;
    $zip->open($path);
    foreach ($cells as $sheet => $values) {
        $name = "xl/worksheets/sheet{$sheet}.xml";
        $xml = $zip->getFromName($name);

        foreach ($values as $address => $value) {
            $found = 0;
            $xml = preg_replace_callback(
                '#<c r="'.$address.'"((?:\s[^>]*?)?)(?:/>|>.*?</c>)#s',
                function ($m) use ($address, $value) {
                    $style = preg_match('/\ss="\d+"/', $m[1], $s) ? $s[0] : '';

                    return match (true) {
                        is_bool($value) => '<c r="'.$address.'"'.$style.' t="b"><v>'.(int) $value.'</v></c>',
                        is_int($value) => '<c r="'.$address.'"'.$style.'><v>'.$value.'</v></c>',
                        default => '<c r="'.$address.'"'.$style.' t="inlineStr"><is><t>'.htmlspecialchars($value, ENT_XML1).'</t></is></c>',
                    };
                },
                $xml,
                1,
                $found,
            );
            expect($found)->toBe(1, "cell {$address} of sheet {$sheet} is not in the official template");
        }
        $zip->addFromString($name, $xml);
    }
    $zip->close();

    return $path;
}

/** The cells a person with a small but complete PDS would fill in. */
function pdsAnswers(): array
{
    return [
        1 => [
            'D13' => '15/03/1990', 'D15' => 'Butuan City', 'D16' => true, 'D17' => false, 'E17' => true,
            'D22' => '1.55 M', 'D24' => '50 kg', 'D25' => 'o+', 'D29' => '1234-5678-9012', 'D31' => '123456789012',
            'D32' => '1234567890123456', 'D33' => '123-456-789', 'D34' => 'AGN-001',
            'J13' => true, 'I17' => '12', 'L17' => 'Rizal St.', 'I19' => 'Villa Mar', 'L19' => 'Libertad', 'I22' => 'Butuan City',
            'L22' => 'Agusan del Norte', 'I24' => '8600', 'I25' => '12', 'L25' => 'Rizal St.', 'L27' => 'Libertad', 'I29' => 'Butuan City',
            'L29' => 'Agusan del Norte', 'I32' => '085 342 1234', 'I33' => 9171234567, 'I34' => 'juan@example.com',
            'D36' => 'Dela Cruz', 'D37' => 'Maria', 'D38' => 'Santos', 'D39' => 'Teacher', 'D44' => 'Reyes', 'D45' => 'Pedro',
            'D48' => 'Garcia', 'D49' => 'Ana', 'I37' => 'Juanito Dela Cruz', 'M37' => '01/02/2015', 'I38' => 'N/A',
            'D55' => 'Libertad Elementary School', 'J55' => '1996', 'K55' => '2002', 'M55' => '2002',
            'D58' => 'Caraga State University', 'G58' => 'BS Agriculture', 'J58' => '2006', 'K58' => '2010', 'M58' => '2010', 'N58' => 'Cum Laude',
        ],
        2 => [
            'A5' => 'Civil Service Professional', 'F5' => '85.5', 'G5' => '12/08/2011', 'I5' => 'Butuan City', 'L5' => 'N/A',
            'A18' => '01/06/2012', 'C18' => '31/12/2015', 'D18' => 'Agriculturist I', 'G18' => 'Department of Agriculture',
            'J18' => '21,877.00', 'K18' => 'SG 11-2', 'L18' => 'Permanent', 'M18' => 'Y',
            'A19' => '01/01/2016', 'C19' => 'Present', 'D19' => 'Project Aide', 'G19' => 'Private Co.', 'J19' => '15000', 'L19' => 'COS', 'M19' => 'N',
        ],
        3 => [
            'A5' => 'Seminar on Organic Farming', 'E5' => '03/02/2018', 'F5' => '05/02/2018', 'G5' => '24 hrs', 'H5' => 'technical', 'I5' => 'DA-RFO 5',
            'A27' => 'Barangay Clean-up Group, Libertad', 'E27' => '01/05/2019', 'F27' => '01/05/2019', 'G27' => '8', 'H27' => 'Volunteer',
            'A39' => 'Gardening', 'C39' => 'Best Employee 2018', 'I39' => 'Farmers Association',
        ],
        4 => [
            'J3' => true, 'H8' => true, 'J13' => true, 'H13' => false, 'J18' => true, 'J23' => true,
            'A52' => 'Engr. Jose Rizal', 'G52' => 'DA-RFO 5, Pili', 'H52' => '09171234567',
            'D61' => 'Passport', 'D62' => 'P1234567A', 'D64' => '10/01/2022 / DFA Manila',
        ],
    ];
}

it('reads a filled copy of the official 2026 form into PDS sections', function () {
    $result = (new PdsExcelImportService)->read(filledPds(pdsAnswers()));
    $draft = $result['draft'];

    expect($draft['personal'])->toMatchArray([
        'date_of_birth' => '1990-03-15', 'birth_place' => 'Butuan City', 'sex' => 'Male', 'civil_status' => 'Married',
        'height' => '1.55', 'weight' => '50', 'blood_type' => 'O+', 'citizenship' => 'Filipino',
        'res_house_no' => '12', 'res_street' => 'Rizal St.', 'res_subdivision' => 'Villa Mar', 'res_barangay' => 'Libertad',
        'res_city' => 'Butuan City', 'res_province' => 'Agusan del Norte', 'res_zipcode' => '8600',
        'perm_street' => 'Rizal St.', 'perm_barangay' => 'Libertad', 'mobile_number' => '09171234567',
        'email' => 'juan@example.com', 'pagibig_number' => '1234-5678-9012', 'tin_number' => '123-456-789',
        'agency_employee_no' => 'AGN-001',
    ]);

    expect($draft['family'])->toMatchArray([
        'spouse_surname' => 'Dela Cruz', 'spouse_first_name' => 'Maria', 'spouse_middle_name' => 'Santos', 'spouse_occupation' => 'Teacher',
        'father_surname' => 'Reyes', 'father_first_name' => 'Pedro', 'mother_surname' => 'Garcia', 'mother_first_name' => 'Ana',
    ])->and($draft['children'])->toBe([['full_name' => 'Juanito Dela Cruz', 'date_of_birth' => '2015-02-01']]);

    expect($draft['education'])->toHaveCount(2)
        ->and($draft['education'][0])->toMatchArray(['level' => 'Elementary', 'school_name' => 'Libertad Elementary School', 'period_from' => '1996', 'period_to' => '2002'])
        ->and($draft['education'][1])->toMatchArray(['level' => 'College', 'course' => 'BS Agriculture', 'honors_received' => 'Cum Laude']);

    expect($draft['eligibilities'])->toHaveCount(1)
        ->and($draft['eligibilities'][0])->toMatchArray(['career_service' => 'Civil Service Professional', 'rating' => '85.5', 'date_of_examination' => '2011-08-12', 'license_number' => 'N/A']);

    expect($draft['work_experience'])->toHaveCount(2)
        ->and($draft['work_experience'][0])->toMatchArray([
            'date_from' => '2012-06-01', 'date_to' => '2015-12-31', 'is_present' => false, 'position_title' => 'Agriculturist I',
            'department' => 'Department of Agriculture', 'monthly_salary' => '21877.00', 'salary_grade' => '11-2',
            'status_of_appointment' => 'Permanent', 'is_government_service' => true,
        ])
        ->and($draft['work_experience'][1])->toMatchArray([
            'date_to' => null, 'is_present' => true, 'status_of_appointment' => 'Contract of Service', 'is_government_service' => false,
        ]);

    expect($draft['trainings'][0])->toMatchArray([
        'title' => 'Seminar on Organic Farming', 'date_from' => '2018-02-03', 'date_to' => '2018-02-05',
        'number_of_hours' => '24', 'type_of_ld' => 'Technical', 'conducted_by' => 'DA-RFO 5',
    ]);
    expect($draft['voluntary_work'][0])->toMatchArray(['organization_name' => 'Barangay Clean-up Group, Libertad', 'number_of_hours' => '8', 'position' => 'Volunteer']);
    expect($draft['other_info'])->toBe([
        'special_skills' => ['Gardening'], 'non_academic_distinctions' => ['Best Employee 2018'], 'organization_memberships' => ['Farmers Association'],
    ]);

    expect($draft['questions'])->toBe(['q34_a' => false, 'q34_b' => true, 'q35_a' => false, 'q35_b' => false, 'q36' => false])
        ->and($draft['references'])->toBe([['name' => 'Engr. Jose Rizal', 'address' => 'DA-RFO 5, Pili', 'telephone' => '09171234567']])
        ->and($draft['government_id'])->toBe(['id_type' => 'Passport', 'id_number' => 'P1234567A', 'date_of_issuance' => '2022-01-10', 'place_of_issuance' => 'DFA Manila']);
});

it('says what it could not read instead of guessing', function () {
    $answers = pdsAnswers();
    $answers[1]['D13'] = 'sometime in March';   // not a date
    $answers[2]['L18'] = 'Regular';              // not in the appointment list
    $answers[4]['H8'] = true;                    // YES: details must be typed by the person

    $result = (new PdsExcelImportService)->read(filledPds($answers));

    expect($result['draft']['personal'])->not->toHaveKey('date_of_birth')
        ->and($result['draft']['work_experience'][0]['status_of_appointment'])->toBeNull();

    $notes = implode("\n", $result['notes']);
    expect($notes)->toContain('"sometime in March" was not understood as a date')
        ->toContain('"Regular" is not in the list')
        ->toContain('ticked YES for item 34.B')
        ->toContain('Personal information: not found in the file:');
});

it('turns typed places into the spelling of the Philippine lists', function () {
    $province = \App\Models\PhProvince::forceCreate(['code' => 'P1', 'name' => 'Agusan del Norte', 'region' => 'Caraga']);
    $city = \App\Models\PhCity::forceCreate(['code' => 'C1', 'province_id' => $province->id, 'name' => 'Butuan City', 'zip_code' => '8600', 'is_city' => true]);
    \App\Models\PhBarangay::forceCreate(['code' => 'B1', 'city_id' => $city->id, 'name' => 'Libertad']);

    $answers = [1 => ['L22' => 'agusan del norte', 'I22' => 'City of Butuan', 'L19' => 'Brgy. Libertad', 'I24' => 'x']];
    $personal = (new PdsExcelImportService)->read(filledPds($answers))['draft']['personal'];

    expect($personal)->toMatchArray([
        'res_province' => 'Agusan del Norte', 'res_city' => 'Butuan City (City)', 'res_barangay' => 'Libertad', 'res_zipcode' => 'x',
    ]);

    // An unknown barangay is kept as typed and reported.
    $answers[1]['L19'] = 'Nowhere';
    $result = (new PdsExcelImportService)->read(filledPds($answers));
    expect($result['draft']['personal']['res_barangay'])->toBe('Nowhere')
        ->and(implode("\n", $result['notes']))->toContain('Residential barangay "Nowhere" is not in the list for Butuan City');
});

it('reads a dual citizenship and its country from the drop-down', function () {
    $answers = [1 => ['J13' => false, 'K13' => true, 'M14' => true, 'J16' => 5]]; // line 5 of Q11:Q217 = Q15
    $result = (new PdsExcelImportService)->read(filledPds($answers));

    expect($result['draft']['personal'])->toMatchArray(['citizenship' => 'Dual Citizenship', 'citizenship_type' => 'by_naturalization', 'citizenship_country' => 'Algeria']);
});

it('refuses a file that is not the 2026 form', function () {
    $path = tempnam(sys_get_temp_dir(), 'old').'.xlsx';
    copy(PDS_TEMPLATE, $path);
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->addFromString('xl/worksheets/sheet1.xml', str_replace('Revised 2026', 'Revised 2017', $xml));
    $zip->close();

    // The marker lives in the shared strings, so patch those as well.
    $zip->open($path);
    $strings = (string) $zip->getFromName('xl/sharedStrings.xml');
    $zip->addFromString('xl/sharedStrings.xml', str_replace('Revised 2026', 'Revised 2017', $strings));
    $zip->close();

    expect(fn () => (new PdsExcelImportService)->read($path))->toThrow(RuntimeException::class, 'not the CS Form No. 212 (Revised 2026)');
});

it('reads text, numbers, ticks and dates the way Excel stores them', function () {
    $path = tempnam(sys_get_temp_dir(), 'mini').'.xlsx';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="One" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="worksheets/sheet1.xml"/></Relationships>');
    $zip->addFromString('xl/sharedStrings.xml', '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Plain</t></si><si><r><t>Rich </t></r><r><t>text</t></r></si></sst>');
    $zip->addFromString('xl/styles.xml', '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="2"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/><numFmt numFmtId="165" formatCode="#,##0.00"/></numFmts><cellXfs count="4"><xf numFmtId="0"/><xf numFmtId="14"/><xf numFmtId="164"/><xf numFmtId="165"/></cellXfs></styleSheet>');
    $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1">'
        .'<c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="b"><v>1</v></c><c r="D1" t="b"><v>0</v></c>'
        .'<c r="E1" s="1"><v>32947</v></c><c r="F1" s="2"><v>44927</v></c><c r="G1" s="3"><v>21877</v></c><c r="H1"><v>50.000000000000007</v></c>'
        .'<c r="I1" t="inlineStr"><is><t> padded </t></is></c><c r="J1" t="e"><v>#N/A</v></c><c r="K1" t="str"><v>formula text</v></c></row></sheetData></worksheet>');
    $zip->close();

    $cells = (new XlsxReader($path))->cells('One');

    expect($cells)->toBe([
        'A1' => 'Plain', 'B1' => 'Rich text', 'C1' => 'TRUE', 'D1' => 'FALSE',
        'E1' => '1990-03-15', 'F1' => '2023-01-01', 'G1' => '21877', 'H1' => '50',
        'I1' => 'padded', 'K1' => 'formula text',
    ]);
});

it('lets a signed-in person read an upload and rejects other files', function () {
    $user = pdsUser();

    $ok = $this->actingAs($user)->post(route('pds.import'), ['file' => new UploadedFile(filledPds(pdsAnswers()), 'my-pds.xlsx', null, null, true)]);
    $ok->assertOk()->assertJsonPath('draft.personal.sex', 'Male')->assertJsonPath('counts.education', 2);

    $this->actingAs($user)->postJson(route('pds.import'), ['file' => UploadedFile::fake()->create('pds.pdf', 10, 'application/pdf')])
        ->assertJsonValidationErrors('file');

    $this->actingAs($user)->postJson(route('pds.import'), ['file' => UploadedFile::fake()->createWithContent('pds.xlsx', 'not a zip')])
        ->assertStatus(422)->assertJsonValidationErrors('file');

    $this->actingAs($user)->postJson(route('pds.import'))->assertJsonValidationErrors('file');
});

it('saves nothing when a file is read', function () {
    $user = pdsUser();

    $this->actingAs($user)->post(route('pds.import'), ['file' => new UploadedFile(filledPds(pdsAnswers()), 'my-pds.xlsx', null, null, true)])->assertOk();

    foreach (['pds_personal_info', 'pds_education', 'pds_work_experience', 'pds_family_background'] as $table) {
        $this->assertDatabaseMissing($table, ['user_id' => $user->id]);
    }
});

it('needs a signed-in person', function () {
    $this->postJson(route('pds.import'))->assertUnauthorized();
});

it('refuses an Excel file with an oversized part instead of loading it into memory', function () {
    $path = tempnam(sys_get_temp_dir(), 'pds').'.xlsx';
    copy(PDS_TEMPLATE, $path);

    $zip = new ZipArchive;
    $zip->open($path);
    $zip->addFromString('xl/worksheets/sheet1.xml', $zip->getFromName('xl/worksheets/sheet1.xml').str_repeat(' ', 6 * 1024 * 1024));
    $zip->close();

    expect(fn () => (new PdsExcelImportService)->read($path))->toThrow(RuntimeException::class, 'too large to read');
    @unlink($path);
});

const fs = require('fs');
const path = 'resources/views/settings/roles/permission.blade.php';
let content = fs.readFileSync(path, 'utf8');

const target = '{ id: "access-variable_method", text: "{{__(\'Variable Method\')}}", checked: ($.inArray("access-variable_method", result) >= 0) }';

const addition = `,\r\n                                        { id: "access-payroll_component", text: "{{__('Payroll Component')}}", checked: ($.inArray("access-payroll_component", result) >= 0) },\r\n                                        { id: "access-allowance_master", text: "{{__('Allowance Master')}}", checked: ($.inArray("access-allowance_master", result) >= 0) },\r\n                                        { id: "access-perquisite_master", text: "{{__('Perquisite Master')}}", checked: ($.inArray("access-perquisite_master", result) >= 0) },\r\n                                        { id: "access-ot_rules", text: "{{__('OT Rules')}}", checked: ($.inArray("access-ot_rules", result) >= 0) }`;

if (content.includes(target)) {
    content = content.replace(target, target + addition);
    fs.writeFileSync(path, content, 'utf8');
    console.log('SUCCESSFULLY_UPDATED');
} else {
    console.log('TARGET_NOT_FOUND');
}


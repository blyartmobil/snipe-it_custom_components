<?php

return [

    'does_not_exist' => 'Component does not exist.',

    'create' => [
        'error' => 'Component was not created, please try again.',
        'success' => 'Component created successfully.',
    ],

    'update' => [
        'error' => 'Component was not updated, please try again',
        'success' => 'Component updated successfully.',
    ],

    'delete' => [
        'confirm' => 'Are you sure you wish to delete this component?',
        'error' => 'There was an issue deleting the component. Please try again.',
        'success' => 'The component was deleted successfully.',
        'error_qty' => 'Some components of this type are still checked out. Please check them in and try again.',
    ],

    'checkout' => [
        'error' => 'Component was not checked out, please try again',
        'success' => 'Component checked out successfully.',
        'user_does_not_exist' => 'That user is invalid. Please try again.',
        'unavailable' => 'Not enough components remaining: :remaining remaining, :requested requested ',
        'serial_unavailable' => 'That serial is not available for checkout. It may already be checked out.',
    ],

    'checkin' => [
        'error' => 'Component was not checked in, please try again',
        'success' => 'Component checked in successfully.',
        'user_does_not_exist' => 'That user is invalid. Please try again.',
        'serialized_full_only' => 'Serialized components must be checked in in full.',
    ],

    'serial' => [
        'not_found' => 'Component serial not found.',
        'bulk_import' => [
            'success' => ':count serial(s) imported successfully.',
            'error' => 'Serials were not imported, please try again.',
            'duplicate_in_batch' => 'The scanned queue contains duplicate barcodes.',
        ],
        'update' => [
            'success' => 'Serial updated successfully.',
            'error' => 'Serial was not updated, please try again.',
        ],
        'delete' => [
            'success' => 'Serial deleted successfully.',
            'error' => 'Serial was not deleted, please try again.',
            'checked_out' => 'Cannot delete a serial that is currently checked out.',
        ],
    ],

];

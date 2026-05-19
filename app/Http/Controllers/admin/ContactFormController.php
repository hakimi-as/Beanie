<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactForm;
use Illuminate\Http\Request;

class ContactFormController extends Controller
{
    public function index()
    {
        $contactForms = ContactForm::latest()->get();
        return view('admin.contact_forms.index', compact('contactForms'));
    }

    public function destroy(ContactForm $contact_form)
    {
        $contact_form->delete();
        return redirect()->route('admin.contact_forms.index')->with('success', 'Feedback deleted.');
    }

    public function markRead(ContactForm $contact_form)
    {
        $contact_form->is_read = !$contact_form->is_read;
        $contact_form->save();
        return redirect()->back()->with('success', $contact_form->is_read ? 'Marked as read.' : 'Marked as unread.');
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CbtStudentAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('cbt_student_id')) {
            return redirect()->route('student.login');
        }
        $studentId=(int)$request->session()->get('cbt_student_id');
        $student=\App\Models\Student::find($studentId);
        if(!$student || !$student->is_active){
            $request->session()->forget('cbt_student_id');
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('student.login')->withErrors(['student_id'=>'This student account is no longer active.']);
        }
        return $next($request);
    }
}

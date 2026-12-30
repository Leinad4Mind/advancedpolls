/**
 *
 * Advanced Polls - Poll Length Posting aids
 *
 * @copyright (c) 2015 javiexin ( www.exincastillos.es )
 * @copyright (c) 2026 Leinad4Mind
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 * @author Javier Lopez (javiexin)
 */

var apPollStartInitial = new Date();
var apPollStart  = new Date();
var apPollEnd    = new Date();
var apPollLength = 0; // seconds
var apPollLengthScale = 24; // days by default

function apPadDatePart(value)
{
	return ('0' + value).slice(-2);
}

function apDateTimeValue(date)
{
	return date.getFullYear() + '-' + apPadDatePart(date.getMonth() + 1) + '-' + apPadDatePart(date.getDate())
		+ 'T' + apPadDatePart(date.getHours()) + ':' + apPadDatePart(date.getMinutes());
}

function apMinimumPollEnd()
{
	var minimum = new Date();
	var startInput = document.getElementById('wolfsblvt_poll_start');
	var scheduledStart;
	minimum.setSeconds(0, 0);
	minimum.setMinutes(minimum.getMinutes() + 1);
	if (startInput && startInput.value !== '')
	{
		scheduledStart = new Date(startInput.value);
		if (!isNaN(scheduledStart.getTime()) && scheduledStart.getTime() >= minimum.getTime())
		{
			minimum.setTime(scheduledStart.getTime());
			minimum.setMinutes(minimum.getMinutes() + 1);
		}
	}
	return minimum;
}

function apSelectedPollStart()
{
	var input = document.getElementById('wolfsblvt_poll_start');
	var selected = input && input.value !== '' ? new Date(input.value) : new Date();
	if (isNaN(selected.getTime()))
	{
		selected = new Date();
	}
	selected.setSeconds(0, 0);
	return selected;
}

function apPollScheduleChanged()
{
	var duration = document.getElementById('wolfsblvt_poll_duration').value;
	apPollStartInitial = apSelectedPollStart();
	apPollStart = new Date(apPollStartInitial.getTime());
	if (duration == 'wolfsblvt_poll_length')
	{
		apAdjustLength(document.getElementById('poll_length').value);
	}
	else if (duration == 'wolfsblvt_poll_end')
	{
		apAdjustEndDateTime(document.getElementById('wolfsblvt_poll_end_datetime').value);
	}
}

function apRefreshPollEndMinimum()
{
	var input = document.getElementById('wolfsblvt_poll_end_datetime');
	var minimum = apMinimumPollEnd();
	input.min = apDateTimeValue(minimum);
	return minimum;
}

apInitPollLength();

function apInitPollLength()
{
	var year = document.getElementById('wolfsblvt_poll_end_year').value;
	var mon = document.getElementById('wolfsblvt_poll_end_mon').value;
	var mday = document.getElementById('wolfsblvt_poll_end_mday').value;
	var hours = document.getElementById('wolfsblvt_poll_end_hours').value;
	var minutes = document.getElementById('wolfsblvt_poll_end_minutes').value;
	var lengthInput = document.getElementById('poll_length');
	var length = lengthInput.value;
	if (Number(length) > Number(lengthInput.max)) {
		lengthInput.max = Math.ceil(length);
	}
	apPollLength = length * apPollLengthScale * 3600;
	if (length > 0 && year > 0 && mon > 0 && mday > 0)
	{
		// Set the date together so opening the form on the 31st cannot skip a short month.
		apPollEnd.setFullYear(year, mon - 1, mday);
		apPollEnd.setHours(hours, minutes, 0, 0);

		// An existing duration runs from the original start, even after the poll closes.
		apPollStart.setTime(apPollEnd.getTime() - apPollLength * 1000);
	}
	else
	{
		apPollStart = apSelectedPollStart();
		apPollEnd.setTime(apPollStart.getTime() + apPollLength * 1000);
	}
	apPollStartInitial = new Date(apPollStart.getTime());

	var duration = (length > 0) ? 1 : 0;
	document.getElementById('wolfsblvt_poll_duration').selectedIndex = duration;
	apChangeDuration(document.getElementById('wolfsblvt_poll_duration').value);
}

function apChangeDuration(val)
{
	var minimum;
	// Only the active control participates in validation. phpBB still needs poll_length.
	document.getElementById('wolfsblvt_poll_end_datetime').disabled = val !== 'wolfsblvt_poll_end';
	document.getElementById('poll_length').readOnly = val !== 'wolfsblvt_poll_length';
	if (val == 'wolfsblvt_poll_end')
	{
		minimum = apRefreshPollEndMinimum();
		if (apPollEnd.getTime() < minimum.getTime()) apPollEnd.setTime(minimum.getTime());
	}
	apUpdatePollEnd(val != '');
	document.getElementById('wolfsblvt_poll_length').style.display='none';
	document.getElementById('wolfsblvt_poll_end').style.display='none';
	if (val !== '') {
		document.getElementById(val).style.display = 'inline-flex';
	}
}

function apAdjustLengthScale(newScale)
{
	apPollLengthScale = newScale;
	apUpdatePollEnd(true);
}

function apAdjustLength(val)
{
	apPollLength = val * apPollLengthScale * 3600;
	apPollEnd.setTime(apPollStart.getTime() + apPollLength * 1000);
	apUpdatePollEnd(true);
}

function apAdjustEnd(what, val)
{
	if (what == "year")	{
		apPollEnd.setFullYear(val);
	} else if (what == "mon") {
		apPollEnd.setMonth(val - 1);
	} else if (what == "mday") {
		apPollEnd.setDate(val);
	} else if (what == "hours") {
		apPollEnd.setHours(val);
	} else if (what == "minutes") {
		apPollEnd.setMinutes(val);
	}
	apUpdatePollEnd(true);
}

function apAdjustEndDateTime(val)
{
	var selected = new Date(val);
	var minimum;
	if (val == '' || isNaN(selected.getTime()))
	{
		return;
	}
	minimum = apRefreshPollEndMinimum();
	if (selected.getTime() < minimum.getTime()) selected = minimum;
	apPollEnd.setTime(selected.getTime());
	apPollEnd.setSeconds(0, 0);
	apUpdatePollEnd(true);
}

function apUpdatePollEnd(fill)
{
	var pollLengthValue =  Math.ceil((apPollEnd.getTime() - apPollStartInitial.getTime()) / 1000 / 3600 / apPollLengthScale);
	apPollLength = pollLengthValue * apPollLengthScale * 3600;
	apPollStart.setTime(apPollEnd.getTime() - apPollLength * 1000);

	if (fill) {
		document.getElementById('wolfsblvt_poll_end_datetime').value = apDateTimeValue(apPollEnd);
		document.getElementById('wolfsblvt_poll_end_label').innerHTML = apPollEnd.getFullYear() + "/" + (apPollEnd.getMonth() + 1) + "/" + apPollEnd.getDate() + "&nbsp;" + ("0" + apPollEnd.getHours()).slice(-2) + ":" + ("0" + apPollEnd.getMinutes()).slice(-2);
		document.getElementById('wolfsblvt_poll_end_year').value = apPollEnd.getFullYear();
		document.getElementById('wolfsblvt_poll_end_mon').value = apPollEnd.getMonth() + 1;
		document.getElementById('wolfsblvt_poll_end_mday').value = apPollEnd.getDate();
		document.getElementById('wolfsblvt_poll_end_hours').value = apPollEnd.getHours();
		document.getElementById('wolfsblvt_poll_end_minutes').value = apPollEnd.getMinutes();
		document.getElementById('poll_length').value = pollLengthValue;
	} else {
		document.getElementById('wolfsblvt_poll_end_datetime').value = "";
		document.getElementById('wolfsblvt_poll_end_label').innerHTML = "";
		document.getElementById('wolfsblvt_poll_end_year').value = "";
		document.getElementById('wolfsblvt_poll_end_mon').value = "";
		document.getElementById('wolfsblvt_poll_end_mday').value = "";
		document.getElementById('wolfsblvt_poll_end_hours').value = "";
		document.getElementById('wolfsblvt_poll_end_minutes').value = "";
		document.getElementById('poll_length').value = 0;
	}
}
